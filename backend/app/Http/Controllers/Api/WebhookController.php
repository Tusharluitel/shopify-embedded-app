<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\Product;
use App\Services\ShopifyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function productCreate(Request $request)
    {
        if (!$this->verifyWebhook($request)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        try {
            $productData = $request->all();
            $shop = $request->header('X-Shopify-Shop-Domain');

            $store = Store::where('shop_domain', $shop)->first();

            if (!$store) {
                Log::warning('Webhook received for unknown store', ['shop' => $shop]);
                return response()->json(['message' => 'Store not found'], 404);
            }

            $tags = isset($productData['tags']) && !empty($productData['tags'])
                ? array_map('trim', explode(',', $productData['tags']))
                : [];

            Product::updateOrCreate(
                ['shopify_product_id' => (string) $productData['id']],
                [
                    'store_id' => $store->id,
                    'title' => $productData['title'],
                    'body_html' => $productData['body_html'] ?? '',
                    'vendor' => $productData['vendor'] ?? '',
                    'product_type' => $productData['product_type'] ?? '',
                    'handle' => $productData['handle'],
                    'status' => strtolower($productData['status'] ?? 'active'),
                    'tags' => $tags,
                    'variants' => $productData['variants'] ?? [],
                    'images' => $productData['images'] ?? [],
                    'published_at' => $productData['published_at'] ?? null,
                ]
            );

            Log::info('Product processed via webhook', ['product_id' => $productData['id'], 'topic' => $request->header('X-Shopify-Topic')]);

            return response()->json(['message' => 'Product processed'], 200);
        } catch (\Exception $e) {
            Log::error('Webhook processing failed', [
                'topic' => $request->header('X-Shopify-Topic'),
                'error' => $e->getMessage()
            ]);
            return response()->json(['error' => 'Internal server error'], 500);
        }
    }

    public function productUpdate(Request $request)
    {
        return $this->productCreate($request);
    }

    public function productDelete(Request $request)
    {
        if (!$this->verifyWebhook($request)) {
            return response()->json(['error' => 'Unauthorized'], 401);
        }

        try {
            $productData = $request->all();
            $shop = $request->header('X-Shopify-Shop-Domain');

            $store = Store::where('shop_domain', $shop)->first();

            if (!$store) {
                return response()->json(['message' => 'Store not found'], 404);
            }

            $product = Product::where('shopify_product_id', $productData['id'])
                ->where('store_id', $store->id)
                ->first();

            if ($product) {
                $product->delete();
                Log::info('Product deleted via webhook', ['product_id' => $productData['id']]);
            }

            return response()->json(['message' => 'Product deleted'], 200);
        } catch (\Exception $e) {
            Log::error('Product delete webhook failed', ['error' => $e->getMessage()]);
            return response()->json(['error' => 'Internal server error'], 500);
        }
    }

    protected function verifyWebhook(Request $request)
    {
        $hmacHeader = $request->header('X-Shopify-Hmac-Sha256');
        $data = $request->getContent();

        return ShopifyService::verifyWebhook($data, $hmacHeader);
    }
}
