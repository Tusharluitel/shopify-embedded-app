# Shopify Embedded App - Technical Assignment

A full-stack Shopify embedded app built with Laravel backend and React + Shopify Polaris frontend. This app connects to a merchant's Shopify store, syncs products and collections, and displays them in a beautiful Polaris-powered dashboard.

## Features

-  **OAuth 2.0 Authentication** - Secure Shopify app installation flow
-  **Product Sync** - Fetch and store products from Shopify Admin API (GraphQL)
-  **Collections Sync** - Fetch and store product collections
-  **Dashboard Overview** - Summary cards showing total products, collections, and last sync time
-  **Products Listing** - Searchable, filterable product list with pagination
-  **Webhooks** - Automatic updates in the backend when products are created/updated/deleted
-  **Shopify Polaris UI** - Professional, merchant-friendly interface

## Tech Stack

### Backend
- **Framework**: Laravel 12
- **Database**: MySQL
- **API**: Shopify Admin API (GraphQL 2026-01)


### Frontend
- **Framework**: React 19
- **UI Library**: Shopify Polaris 13.x
- **Routing**: React Router v6
- **HTTP Client**: Axios
- **Styling**: Shopify Polaris CSS

## Prerequisites

Before you begin, ensure you have:

1. **Shopify Partner Account** - [Sign up here](https://partners.shopify.com/)
2. **Development Store** - Create one in your Partner Dashboard
3. **PHP 8.2+** and **Composer** installed
4. **Node.js 18+** and **npm** installed
5. **MySQL** database server running
6. **ngrok** or similar tunneling service for HTTPS (required for OAuth)

## Installation & Setup

### 1. Clone the Repository

```bash
git clone <your-repo-url>
cd shopify-embedded-app
```

### 2. Backend Setup (Laravel)

```bash
cd backend

# Install PHP dependencies
composer install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Configure database in .env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=shopify_app
DB_USERNAME=root
DB_PASSWORD=your_password

# Configure Shopify credentials in .env
SHOPIFY_API_KEY=your_api_key_from_partner_dashboard
SHOPIFY_API_SECRET=your_api_secret_from_partner_dashboard
SHOPIFY_API_VERSION=2026-01
SHOPIFY_SCOPES=read_products,write_products
FRONTEND_URL=http://localhost:3000

# Run database migrations
php artisan migrate

# Start the Laravel development server
php artisan serve
# Server will run on http://localhost:8000
```

### 3. Frontend Setup (React)

```bash
cd frontend

# Install npm dependencies
npm install --legacy-peer-deps

# Copy environment file
cp .env.example .env

# Configure backend API URL in .env
REACT_APP_API_URL=http://localhost:8000

# Start the React development server
npm start
# Server will run on http://localhost:3000
```

### 4. Shopify App Configuration

1. Go to your [Shopify Partner Dashboard](https://partners.shopify.com/)
2. Create a new app or use an existing one
3. Configure the following URLs:

#### OAuth Redirect URLs
Set up ngrok for HTTPS tunneling:
```bash
ngrok http 8000
```

Use the ngrok HTTPS URL (e.g., `https://abc123.ngrok.io`) and configure:
- **App URL**: `https://your-ngrok-url.ngrok.io`
- **Allowed redirection URL(s)**: `https://your-ngrok-url.ngrok.io/auth/shopify/callback`

#### Update Backend .env
```env
APP_URL=https://your-ngrok-url.ngrok.io
```

#### API Scopes Used
This app requests the following Shopify API scopes:
- `read_products` - Read product data
- `write_products` - Sync and update products

### 5. Install the App

1. Build the installation URL:
   ```
   https://your-ngrok-url.ngrok.io/auth/shopify?shop=your-store.myshopify.com
   ```
2. Visit this URL in your browser
3. You'll be redirected to Shopify to authorize the app
4. After authorization, you'll be redirected back to the React dashboard at `http://localhost:3000`

## Project Structure

```
shopify-embedded-app/
├── backend/                    # Laravel API
│   ├── app/
│   │   ├── Http/
│   │   │   └── Controllers/
│   │   │       ├── ShopifyAuthController.php    # OAuth flow
│   │   │       └── Api/
│   │   │           ├── DashboardController.php  # Dashboard stats
│   │   │           ├── ProductController.php    # Product listing
│   │   │           ├── SyncController.php       # Manual sync
│   │   │           └── WebhookController.php    # Webhook handlers
│   │   ├── Models/
│   │   │   ├── Store.php                        # Store model
│   │   │   ├── Product.php                      # Product model
│   │   │   ├── Collection.php                   # Collection model
│   │   │   └── SyncLog.php                      # Sync log model
│   │   └── Services/
│   │       ├── ShopifyService.php               # Shopify API client
│   │       └── ProductSyncService.php           # Sync logic
│   ├── config/
│   │   ├── shopify.php                          # Shopify config
│   │   └── cors.php                             # CORS config
│   ├── database/
│   │   └── migrations/                          # Database migrations
│   └── routes/
│       ├── api.php                              # API routes
│       └── web.php                              # OAuth routes
│
└── frontend/                   # React + Polaris UI
    ├── src/
    │   ├── components/
    │   │   └── Navigation.js                    # Navigation menu
    │   ├── pages/
    │   │   ├── Dashboard.js                     # Dashboard page
    │   │   └── Products.js                      # Products listing
    │   ├── services/
    │   │   └── api.js                           # Axios instance
    │   ├── config/
    │   │   └── api.js                           # API config
    │   └── App.js                               # Main app component
    └── package.json
```

## Usage

### Manual Product Sync

1. Navigate to the **Dashboard** page
2. Click the **"Sync Products"** button in the top right
3. Wait for the sync to complete (progress shown with loading state)
4. Summary cards will update with the latest data

### Browse Products

1. Navigate to the **Products** page from the sidebar
2. Use the **search bar** to find products by title
3. Use the **status filter** to filter by Active, Draft, or Archived
4. Navigate through pages using the **pagination controls** at the bottom

### Webhooks (Bonus Feature)

To enable automatic product updates via webhooks:

1. Register webhook endpoints in your Shopify Partner Dashboard:
   ```
   products/create → https://ngrok-url.ngrok.io/api/webhooks/products/create
   products/update → https://ngrok-url.ngrok.io/api/webhooks/products/update
   products/delete → https://ngrok-url.ngrok.io/api/webhooks/products/delete
   ```

2. When you create, update, or delete a product in your Shopify admin, the app will automatically update the local database

## Architecture

### Backend Architecture

```
┌─────────────────┐
│  Shopify Store  │
└────────┬────────┘
         │ OAuth & GraphQL API
         ▼
┌─────────────────────────────────┐
│  Laravel Backend                │
│  ┌────────────────────────────┐ │
│  │ ShopifyService             │ │ ← Handles GraphQL queries
│  └────────────────────────────┘ │
│  ┌────────────────────────────┐ │
│  │ ProductSyncService         │ │ ← Sync logic & pagination
│  └────────────────────────────┘ │
│  ┌────────────────────────────┐ │
│  │ Controllers                │ │ ← API endpoints
│  │ - Auth, Dashboard, Sync    │ │
│  └────────────────────────────┘ │
└──────────────┬──────────────────┘
               │ JSON API
               ▼
┌─────────────────────────────────┐
│  MySQL Database                 │
│  - stores                       │
│  - products                     │
│  - collections                  │
│  - sync_logs                    │
└─────────────────────────────────┘
```

### Frontend Architecture

```
┌─────────────────────────────────┐
│  React + Shopify Polaris        │
│  ┌────────────────────────────┐ │
│  │ AppProvider (Polaris)      │ │
│  │   ┌──────────────────────┐ │ │
│  │   │ Router               │ │ │
│  │   │  - Dashboard         │ │ │
│  │   │  - Products          │ │ │
│  │   └──────────────────────┘ │ │
│  └────────────────────────────┘ │
│  ┌────────────────────────────┐ │
│  │ Axios API Client           │ │
│  │ (auto-adds shop param)     │ │
│  └────────────────────────────┘ │
└──────────────┬──────────────────┘
               │ HTTP Requests
               ▼
      Laravel Backend API
```

### Data Flow

1. **OAuth Flow**: User installs app → Laravel exchanges code for access token → Stores token in database
2. **Manual Sync**: User clicks sync → ProductSyncService fetches products via GraphQL → Stores in database
3. **Product Listing**: React app requests `/api/products` → Laravel queries database → Returns paginated JSON
4. **Webhooks**: Shopify sends webhook → Laravel verifies HMAC → Updates database automatically
