<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ShopifyService
{
    protected $shopDomain;
    protected $accessToken;
    protected $apiVersion;

    public function __construct($shopDomain, $accessToken)
    {
        $this->shopDomain = $shopDomain;
        $this->accessToken = $accessToken;
        $this->apiVersion = config('shopify.api_version');
    }

    protected function graphQL(string $query, array $variables = [])
    {
        $url = "https://{$this->shopDomain}/admin/api/{$this->apiVersion}/graphql.json";

        $body = ['query' => $query];
        if (!empty($variables)) {
            $body['variables'] = $variables;
        }

        $response = Http::withHeaders([
            'X-Shopify-Access-Token' => $this->accessToken,
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'User-Agent' => 'Laravel Shopify App',
        ])->post($url, $body);

        if ($response->failed()) {
            Log::error('Shopify API Request Failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new \Exception('Shopify API request failed: ' . $response->body());
        }

        $data = $response->json();

        if (isset($data['errors'])) {
            Log::error('Shopify GraphQL Errors', ['errors' => $data['errors']]);
            throw new \Exception('GraphQL errors: ' . json_encode($data['errors']));
        }

        return $data['data'] ?? [];
    }

    /**
     * Fetch products from Shopify with pagination
     */
    public function getProducts($cursor = null, $limit = 50)
    {
        $cursorParam = $cursor ? ", after: \"{$cursor}\"" : '';

        $query = <<<GQL
        {
            products(first: {$limit}{$cursorParam}) {
                edges {
                    cursor
                    node {
                        id
                        title
                        descriptionHtml
                        vendor
                        productType
                        handle
                        status
                        tags
                        publishedAt
                        variants(first: 100) {
                            edges {
                                node {
                                    id
                                    title
                                    price
                                    sku
                                    inventoryQuantity
                                }
                            }
                        }
                        images(first: 10) {
                            edges {
                                node {
                                    id
                                    url
                                    altText
                                }
                            }
                        }
                    }
                }
                pageInfo {
                    hasNextPage
                    endCursor
                }
            }
        }
        GQL;

        return $this->graphQL($query);
    }

    public function getCollections($cursor = null, $limit = 50)
    {
        $cursorParam = $cursor ? ", after: \"{$cursor}\"" : '';

        $query = <<<GQL
        {
            collections(first: {$limit}{$cursorParam}) {
                edges {
                    cursor
                    node {
                        id
                        title
                        handle
                        descriptionHtml
                        productsCount {
                            count
                        }
                        updatedAt
                    }
                }
                pageInfo {
                    hasNextPage
                    endCursor
                }
            }
        }
        GQL;

        return $this->graphQL($query);
    }

    public function getShopInfo()
    {
        $query = <<<GQL
        {
            shop {
                name
                email
                myshopifyDomain
                primaryDomain {
                    url
                }
            }
        }
        GQL;

        return $this->graphQL($query);
    }

    public function registerWebhooks()
    {
        $appUrl = config('app.url', env('APP_URL'));
        $topics = ['PRODUCTS_CREATE', 'PRODUCTS_UPDATE', 'PRODUCTS_DELETE'];

        foreach ($topics as $topic) {
            $path = strtolower(str_replace('_', '/', $topic));
            $address = "{$appUrl}/api/webhooks/{$path}";

            $query = <<<GQL
            mutation webhookSubscriptionCreate(\$topic: WebhookSubscriptionTopic!, \$webhookSubscription: WebhookSubscriptionInput!) {
                webhookSubscriptionCreate(topic: \$topic, webhookSubscription: \$webhookSubscription) {
                    userErrors {
                        field
                        message
                    }
                    webhookSubscription {
                        id
                    }
                }
            }
            GQL;

            $variables = [
                'topic' => $topic,
                'webhookSubscription' => [
                    'callbackUrl' => $address,
                    'format' => 'JSON',
                ],
            ];

            $response = $this->graphQL($query, $variables);

            Log::info("Webhook registration for {$topic}", [
                'address' => $address,
                'response' => $response
            ]);
        }
    }

    public static function verifyWebhook($data, $hmacHeader)
    {
        $calculatedHmac = base64_encode(hash_hmac(
            'sha256',
            $data,
            config('shopify.api_secret'),
            true
        ));

        return hash_equals($calculatedHmac, $hmacHeader);
    }

    public static function getAuthUrl($shop, $redirectUri = null)
    {
        $scopes = config('shopify.scopes');
        $apiKey = config('shopify.api_key');
        $redirectUri = $redirectUri ?? config('shopify.redirect_uri');
        $nonce = bin2hex(random_bytes(16));

        session(['shopify_nonce' => $nonce]);

        $params = http_build_query([
            'client_id' => $apiKey,
            'scope' => $scopes,
            'redirect_uri' => $redirectUri,
            'state' => $nonce,
        ]);

        return "https://{$shop}/admin/oauth/authorize?{$params}";
    }

    public static function getAccessToken($shop, $code)
    {
        $url = "https://{$shop}/admin/oauth/access_token";

        $response = Http::withHeaders([
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
            'User-Agent' => 'Laravel Shopify App',
        ])->post($url, [
            'client_id' => config('shopify.api_key'),
            'client_secret' => config('shopify.api_secret'),
            'code' => $code,
        ]);

        if ($response->failed()) {
            throw new \Exception('Failed to obtain access token');
        }

        $data = $response->json();
        return $data['access_token'] ?? null;
    }
}
