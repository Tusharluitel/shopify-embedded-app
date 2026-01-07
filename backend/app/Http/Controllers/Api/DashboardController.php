<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\Product;
use App\Models\Collection;
use App\Models\SyncLog;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Get dashboard summary statistics
     */
    public function index(Request $request)
    {
        $shop = $request->query('shop');

        if (!$shop) {
            return response()->json(['error' => 'Shop parameter required'], 400);
        }

        $store = Store::where('shop_domain', $shop)->first();

        if (!$store) {
            return response()->json(['error' => 'Store not found'], 404);
        }

        $totalProducts = Product::where('store_id', $store->id)
            ->whereNull('deleted_at')
            ->count();

        $collections = Collection::where('store_id', $store->id)->get();
        $totalCollectionsCount = $collections->count();
        $totalProductsInCollections = $collections->sum('products_count');

        $lastSync = SyncLog::where('store_id', $store->id)
            ->where('status', 'completed')
            ->latest('completed_at')
            ->first();

        return response()->json([
            'total_products' => $totalProducts,
            'total_collections' => $totalCollectionsCount,
            'products_in_collections' => $totalProductsInCollections,
            'last_sync_at' => $lastSync?->completed_at?->toIso8601String(),
            'last_sync_type' => $lastSync?->sync_type,
        ]);
    }
}
