<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\SyncController;
use App\Http\Controllers\Api\WebhookController;


Route::get('/dashboard', [DashboardController::class, 'index']);
Route::get('/products', [ProductController::class, 'index']);
Route::post('/sync/products', [SyncController::class, 'syncProducts']);

Route::post('/webhooks/products/create', [WebhookController::class, 'productCreate']);
Route::post('/webhooks/products/update', [WebhookController::class, 'productUpdate']);
Route::post('/webhooks/products/delete', [WebhookController::class, 'productDelete']);
