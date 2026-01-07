import React from 'react';
import { useNavigate, useLocation } from 'react-router-dom';
import { Navigation as PolarisNavigation } from '@shopify/polaris';
import { HomeIcon, ProductIcon } from '@shopify/polaris-icons';

function Navigation() {
    const navigate = useNavigate();
    const location = useLocation();

    return (
        <PolarisNavigation location={location.pathname}>
            <PolarisNavigation.Section
                items={[
                    {
                        url: '/',
                        label: 'Dashboard',
                        icon: HomeIcon,
                        selected: location.pathname === '/',
                        onClick: () => {
                            const shop = sessionStorage.getItem('shopify_shop');
                            navigate(shop ? `/?shop=${shop}` : '/');
                        },
                    },
                    {
                        url: '/products',
                        label: 'Products',
                        icon: ProductIcon,
                        selected: location.pathname === '/products',
                        onClick: () => {
                            const shop = sessionStorage.getItem('shopify_shop');
                            navigate(shop ? `/products?shop=${shop}` : '/products');
                        },
                    },
                ]}
            />
        </PolarisNavigation>
    );
}

export default Navigation;
