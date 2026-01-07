
const API_BASE_URL = process.env.REACT_APP_API_URL || 'http://localhost:8000';

const DEV_SHOP = process.env.REACT_APP_DEV_SHOP || 'test-store.myshopify.com';
const IS_DEV = process.env.NODE_ENV === 'development';

export { API_BASE_URL, DEV_SHOP, IS_DEV };
