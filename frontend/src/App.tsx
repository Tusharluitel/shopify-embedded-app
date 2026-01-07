import React from 'react';
import { BrowserRouter as Router, Routes, Route } from 'react-router-dom';
import { AppProvider, Frame } from '@shopify/polaris';
import '@shopify/polaris/build/esm/styles.css';
import Dashboard from './pages/Dashboard';
import Products from './pages/Products';
import ShopSelector from './pages/ShopSelector';
import Navigation from './components/Navigation';

function App() {
    const urlParams = new URLSearchParams(window.location.search);
    const shop = urlParams.get('shop') || sessionStorage.getItem('shopify_shop');

    if (!shop) {
        return (
            <AppProvider i18n={{}}>
                <ShopSelector />
            </AppProvider>
        );
    }

    return (
        <AppProvider i18n={{}}>
            <Router>
                <Frame navigation={<Navigation />}>
                    <Routes>
                        <Route path="/" element={<Dashboard />} />
                        <Route path="/products" element={<Products />} />
                    </Routes>
                </Frame>
            </Router>
        </AppProvider>
    );
}

export default App;
