import React, { useState, useEffect } from 'react';
import {
    Page,
    Layout,
    Card,
    Text,
    Banner,
    Spinner,
    BlockStack,
} from '@shopify/polaris';
import api from '../services/api';

interface DashboardStats {
    total_products: number;
    total_collections: number;
    products_in_collections: number;
    last_sync_at: string | null;
    last_sync_type?: string;
}

function Dashboard() {
    const [stats, setStats] = useState<DashboardStats>({
        total_products: 0,
        total_collections: 0,
        products_in_collections: 0,
        last_sync_at: null,
    });
    const [loading, setLoading] = useState<boolean>(true);
    const [syncing, setSyncing] = useState<boolean>(false);
    const [error, setError] = useState<string | null>(null);
    const [success, setSuccess] = useState<boolean>(false);

    useEffect(() => {
        fetchDashboardStats();
    }, []);

    const fetchDashboardStats = async () => {
        try {
            setLoading(true);
            setError(null);
            const response = await api.get<DashboardStats>('/api/dashboard');
            setStats(response.data);
        } catch (err: any) {
            setError(err.response?.data?.error || 'Failed to load dashboard stats');
        } finally {
            setLoading(false);
        }
    };

    const handleSync = async () => {
        try {
            setSyncing(true);
            setSuccess(false);
            setError(null);

            await api.post('/api/sync/products');

            setSuccess(true);
            setTimeout(() => {
                fetchDashboardStats();
            }, 1000);
        } catch (err: any) {
            setError(err.response?.data?.message || 'Sync failed');
        } finally {
            setSyncing(false);
        }
    };

    if (loading) {
        return (
            <Page title="Dashboard">
                <div style={{ textAlign: 'center', padding: '50px' }}>
                    <Spinner size="large" />
                </div>
            </Page>
        );
    }

    return (
        <Page
            title="Dashboard"
            primaryAction={{
                content: 'Sync Products',
                onAction: handleSync,
                loading: syncing,
            }}
        >
            <BlockStack gap="400">
                {error && (
                    <Banner title="Error" tone="critical" onDismiss={() => setError(null)}>
                        <p>{error}</p>
                    </Banner>
                )}

                {success && (
                    <Banner
                        title="Success"
                        tone="success"
                        onDismiss={() => setSuccess(false)}
                    >
                        <p>Products synced successfully!</p>
                    </Banner>
                )}

                <Layout>
                    <Layout.Section variant="oneThird">
                        <Card>
                            <BlockStack gap="200">
                                <Text as="h2" variant="headingMd">
                                    Total Products
                                </Text>
                                <Text as="p" variant="heading2xl">
                                    {stats.total_products}
                                </Text>
                            </BlockStack>
                        </Card>
                    </Layout.Section>

                    <Layout.Section variant="oneThird">
                        <Card>
                            <BlockStack gap="200">
                                <Text as="h2" variant="headingMd">
                                    Collections
                                </Text>
                                <Text as="p" variant="heading2xl">
                                    {stats.total_collections}
                                </Text>
                                <Text as="p" variant="bodySm" tone="subdued">
                                    {stats.products_in_collections} total items across collections
                                </Text>
                            </BlockStack>
                        </Card>
                    </Layout.Section>

                    <Layout.Section variant="oneThird">
                        <Card>
                            <BlockStack gap="200">
                                <Text as="h2" variant="headingMd">
                                    Last Sync
                                </Text>
                                <Text as="p" variant="headingLg">
                                    {stats.last_sync_at
                                        ? new Date(stats.last_sync_at).toLocaleString()
                                        : 'Never'}
                                </Text>
                            </BlockStack>
                        </Card>
                    </Layout.Section>
                </Layout>
            </BlockStack>
        </Page>
    );
}

export default Dashboard;
