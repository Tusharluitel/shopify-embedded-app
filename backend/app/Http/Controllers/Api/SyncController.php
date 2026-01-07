<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Services\ProductSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SyncController extends Controller
{
    
    public function syncProducts(Request $request)
    {
        $shop = $request->input('shop');

        if (!$shop) {
            return response()->json(['error' => 'Shop parameter required'], 400);
        }

        $store = Store::where('shop_domain', $shop)->first();

        if (!$store) {
            return response()->json(['error' => 'Store not found'], 404);
        }

        try {
            $syncService = new ProductSyncService($store);

            $productsResult = $syncService->syncProducts();

            $collectionsResult = $syncService->syncCollections();

            return response()->json([
                'success' => true,
                'message' => 'Sync completed successfully',
                'products' => $productsResult,
                'collections' => $collectionsResult,
            ]);
        } catch (\Exception $e) {
            Log::error('Manual sync failed', [
                'store_id' => $store->id,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Sync failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
