<?php

namespace App\Services;

use App\Models\Store;
use App\Models\Product;
use App\Models\Collection;
use App\Models\SyncLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProductSyncService
{
    protected $shopifyService;
    protected $store;

    public function __construct(Store $store)
    {
        $this->store = $store;
        $this->shopifyService = new ShopifyService(
            $store->shop_domain,
            $store->access_token
        );
    }

    /**
     * Sync products from Shopify
     */
    public function syncProducts()
    {
        $syncLog = SyncLog::create([
            'store_id' => $this->store->id,
            'sync_type' => 'products',
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        try {
            $cursor = null;
            $totalSynced = 0;

            do {
                $response = $this->shopifyService->getProducts($cursor);
                $products = $response['products'] ?? [];
                $edges = $products['edges'] ?? [];
                foreach ($edges as $edge) {
                    $this->saveProduct($edge['node']);
                    $totalSynced++;
                }

                $pageInfo = $products['pageInfo'] ?? [];
                $hasNextPage = $pageInfo['hasNextPage'] ?? false;
                $cursor = $pageInfo['endCursor'] ?? null;
            } while ($hasNextPage && $cursor);

            $syncLog->update([
                'status' => 'completed',
                'synced_count' => $totalSynced,
                'completed_at' => now(),
            ]);

            return [
                'success' => true,
                'synced_count' => $totalSynced,
                'sync_log_id' => $syncLog->id,
            ];
        } catch (\Exception $e) {
            Log::error('Product sync failed', [
                'store_id' => $this->store->id,
                'error' => $e->getMessage(),
            ]);

            $syncLog->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'sync_log_id' => $syncLog->id,
            ];
        }
    }

    /**
     * Save or update a product
     */
    protected function saveProduct($productNode)
    {
        $shopifyProductId = $this->extractId($productNode['id']);

        $variants = collect($productNode['variants']['edges'] ?? [])
            ->map(function ($edge) {
                return [
                    'id' => $this->extractId($edge['node']['id']),
                    'title' => $edge['node']['title'],
                    'price' => $edge['node']['price'],
                    'sku' => $edge['node']['sku'],
                    'inventory_quantity' => $edge['node']['inventoryQuantity'],
                ];
            })
            ->toArray();

        $images = collect($productNode['images']['edges'] ?? [])
            ->map(function ($edge) {
                return [
                    'id' => $this->extractId($edge['node']['id']),
                    'url' => $edge['node']['url'],
                    'alt_text' => $edge['node']['altText'],
                ];
            })
            ->toArray();

        Product::updateOrCreate(
            ['shopify_product_id' => $shopifyProductId],
            [
                'store_id' => $this->store->id,
                'title' => $productNode['title'],
                'body_html' => $productNode['descriptionHtml'] ?? '',
                'vendor' => $productNode['vendor'] ?? '',
                'product_type' => $productNode['productType'] ?? '',
                'handle' => $productNode['handle'],
                'status' => strtolower($productNode['status']),
                'tags' => $productNode['tags'] ?? [],
                'variants' => $variants,
                'images' => $images,
                'published_at' => $productNode['publishedAt'] ?? null,
            ]
        );
    }

    public function syncCollections()
    {
        $syncLog = SyncLog::create([
            'store_id' => $this->store->id,
            'sync_type' => 'collections',
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        try {
            $cursor = null;
            $totalSynced = 0;

            do {
                $response = $this->shopifyService->getCollections($cursor);
                $collections = $response['collections'] ?? [];
                $edges = $collections['edges'] ?? [];

                foreach ($edges as $edge) {
                    $this->saveCollection($edge['node']);
                    $totalSynced++;
                }

                $pageInfo = $collections['pageInfo'] ?? [];
                $hasNextPage = $pageInfo['hasNextPage'] ?? false;
                $cursor = $pageInfo['endCursor'] ?? null;
            } while ($hasNextPage && $cursor);

            $syncLog->update([
                'status' => 'completed',
                'synced_count' => $totalSynced,
                'completed_at' => now(),
            ]);

            return [
                'success' => true,
                'synced_count' => $totalSynced,
                'sync_log_id' => $syncLog->id,
            ];
        } catch (\Exception $e) {
            Log::error('Collection sync failed', [
                'store_id' => $this->store->id,
                'error' => $e->getMessage(),
            ]);

            $syncLog->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'completed_at' => now(),
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    protected function saveCollection($collectionNode)
    {
        $shopifyCollectionId = $this->extractId($collectionNode['id']);

        Collection::updateOrCreate(
            ['shopify_collection_id' => $shopifyCollectionId],
            [
                'store_id' => $this->store->id,
                'title' => $collectionNode['title'],
                'handle' => $collectionNode['handle'] ?? '',
                'body_html' => $collectionNode['descriptionHtml'] ?? '',
                'products_count' => $collectionNode['productsCount']['count'] ?? 0,
                'published_at' => $collectionNode['updatedAt'] ?? null,
            ]
        );
    }

    protected function extractId($gid)
    {
        $parts = explode('/', $gid);
        return end($parts);
    }
}
