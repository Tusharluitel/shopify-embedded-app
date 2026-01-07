import axios from 'axios';
import { API_BASE_URL, DEV_SHOP, IS_DEV } from '../config/api';

const api = axios.create({
    baseURL: API_BASE_URL,
    headers: {
        'Content-Type': 'application/json',
    },
});

api.interceptors.request.use(
    (config) => {
        const urlParams = new URLSearchParams(window.location.search);
        let shop = urlParams.get('shop');

        if (shop) {
            sessionStorage.setItem('shopify_shop', shop);
        } else {
            shop = sessionStorage.getItem('shopify_shop');
        }


        if (shop) {
            if (!config.params) {
                config.params = {};
            }
            config.params.shop = shop;
        }

        return config;
    },
    (error) => {
        return Promise.reject(error);
    }
);

api.interceptors.response.use(
    (response) => response,
    (error) => {
        console.error('API Error:', error.response?.data || error.message);
        return Promise.reject(error);
    }
);

export default api;
