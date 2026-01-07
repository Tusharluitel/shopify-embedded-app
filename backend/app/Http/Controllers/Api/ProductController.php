<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    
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

        $query = Product::where('store_id', $store->id)
            ->whereNull('deleted_at');

        if ($request->has('search') && $request->search) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }

        if ($request->has('status') && $request->status && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $products = $query->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json($products);
    }
}
