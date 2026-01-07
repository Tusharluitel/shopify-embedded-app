import React, { useState } from 'react';
import {
    Page,
    Layout,
    Card,
    TextField,
    Button,
    FormLayout,
    Text,
    BlockStack,
    Box,
} from '@shopify/polaris';

function ShopSelector() {
    const [shop, setShop] = useState('');
    const [error, setError] = useState('');

    const handleSubmit = () => {
        if (!shop) {
            setError('Please enter your shop domain');
            return;
        }

        let formattedShop = shop.trim();
        if (!formattedShop.includes('.myshopify.com')) {
            formattedShop += '.myshopify.com';
        }

        const backendUrl = process.env.REACT_APP_API_URL || 'http://localhost:8000';
        window.location.href = `${backendUrl}/auth/shopify?shop=${formattedShop}`;
    };

    return (
        <Page title="Welcome to Shopify Product Sync">
            <Layout>
                <Layout.Section>
                    <Box paddingBlockEnd="400">
                        <BlockStack gap="400">
                            <Text as="p" variant="bodyLg">
                                To get started, please enter your Shopify store domain below. We'll secure a connection to your store to begin syncing your products.
                            </Text>

                            <Card>
                                <FormLayout>
                                    <TextField
                                        label="Shop Domain"
                                        value={shop}
                                        onChange={(value) => {
                                            setShop(value);
                                            setError('');
                                        }}
                                        placeholder="example.myshopify.com"
                                        autoComplete="off"
                                        error={error}
                                        helpText="e.g. your-store.myshopify.com"
                                    />
                                    <Button variant="primary" onClick={handleSubmit}>
                                        Install / Login
                                    </Button>
                                </FormLayout>
                            </Card>
                        </BlockStack>
                    </Box>
                </Layout.Section>
            </Layout>
        </Page>
    );
}

export default ShopSelector;
