<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ShopifyAuthController;

Route::get('/auth/shopify', [ShopifyAuthController::class, 'install']);
Route::get('/auth/shopify/callback', [ShopifyAuthController::class, 'callback']);

Route::get('/', function () {
    return response()->json([
        'message' => 'Shopify Embedded App API',
    ]);
});
