<?php

namespace App\Http\Controllers;

use App\Models\Store;
use App\Services\ShopifyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class ShopifyAuthController extends Controller
{
    
    public function install(Request $request)
    {
        $shop = $request->query('shop');

        if (!$shop) {
            return response()->json(['error' => 'Shop parameter is required'], 400);
        }

        if (!preg_match('/^[a-zA-Z0-9][a-zA-Z0-9\-]*\.myshopify\.com$/', $shop)) {
            if (!str_contains($shop, '.')) {
                $shop .= '.myshopify.com';
            }
        }

        $authUrl = ShopifyService::getAuthUrl($shop);

        session()->save();

        return redirect($authUrl);
    }
    public function callback(Request $request)
    {
        $shop = $request->query('shop');
        $code = $request->query('code');
        $state = $request->query('state');

        $sessionNonce = session('shopify_nonce');

        Log::info('OAuth Callback State Check', [
            'url_state' => $state,
            'session_nonce' => $sessionNonce,
            'all_session' => session()->all(),
        ]);

        $isLocal = config('app.env') === 'local';

        if (!$isLocal && (!$state || $state !== $sessionNonce)) {
            Log::error('Invalid state parameter', [
                'state' => $state,
                'nonce' => $sessionNonce,
            ]);
            return response()->json(['error' => 'Invalid state parameter'], 403);
        }

        if (!$shop || !$code) {
            return response()->json(['error' => 'Missing required parameters'], 400);
        }

        try {
            $accessToken = ShopifyService::getAccessToken($shop, $code);

            if (!$accessToken) {
                throw new \Exception('Failed to obtain access token');
            }

            $shopifyService = new ShopifyService($shop, $accessToken);
            $shopInfo = $shopifyService->getShopInfo();
            $shopData = $shopInfo['shop'] ?? [];
            $store = Store::updateOrCreate(
                ['shop_domain' => $shop],
                [
                    'shop_name' => $shopData['name'] ?? '',
                    'access_token' => $accessToken,
                    'email' => $shopData['email'] ?? '',
                    'is_active' => true,
                ]
            );

            $shopifyService->registerWebhooks();

            Log::info('Store authenticated successfully', ['store_id' => $store->id]);
            $frontendUrl = config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:3000'));
            return redirect("{$frontendUrl}?shop={$shop}&authenticated=true");
        } catch (\Exception $e) {
            Log::error('OAuth callback failed', [
                'shop' => $shop,
                'error' => $e->getMessage(),
            ]);

            $frontendUrl = config('app.frontend_url', env('FRONTEND_URL', 'http://localhost:3000'));
            return redirect("{$frontendUrl}?error=" . urlencode($e->getMessage()));
        }
    }
}
