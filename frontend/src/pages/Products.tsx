import React, { useState, useEffect, useCallback } from 'react';
import {
    Page,
    Card,
    ResourceList,
    ResourceItem,
    Select,
    Filters,
    Text,
    Badge,
    Thumbnail,
    Pagination,
    Spinner,
    Banner,
    BlockStack,
} from '@shopify/polaris';
import { ImageIcon } from '@shopify/polaris-icons';
import api from '../services/api';

interface ProductImage {
    id: string;
    url: string;
    alt_text?: string;
}

interface Product {
    id: number;
    title: string;
    status: string;
    vendor?: string;
    product_type?: string;
    images?: ProductImage[];
}

interface PaginationInfo {
    current_page: number;
    last_page: number;
    total: number;
}

interface ProductsResponse {
    data: Product[];
    current_page: number;
    last_page: number;
    total: number;
}

function Products() {
    const [products, setProducts] = useState<Product[]>([]);
    const [loading, setLoading] = useState<boolean>(true);
    const [error, setError] = useState<string | null>(null);
    const [searchValue, setSearchValue] = useState<string>('');
    const [statusFilter, setStatusFilter] = useState<string>('all');
    const [pagination, setPagination] = useState<PaginationInfo>({
        current_page: 1,
        last_page: 1,
        total: 0,
    });

    useEffect(() => {
        fetchProducts();
    }, [searchValue, statusFilter, pagination.current_page]);

    const fetchProducts = async () => {
        try {
            setLoading(true);
            setError(null);

            const params: any = {
                page: pagination.current_page,
            };

            if (searchValue) {
                params.search = searchValue;
            }

            if (statusFilter !== 'all') {
                params.status = statusFilter;
            }

            const response = await api.get<ProductsResponse>('/api/products', { params });

            setProducts(response.data.data || []);
            setPagination({
                current_page: response.data.current_page,
                last_page: response.data.last_page,
                total: response.data.total,
            });
        } catch (err: any) {
            setError(err.response?.data?.error || 'Failed to load products');
        } finally {
            setLoading(false);
        }
    };

    const handleSearchChange = useCallback((value: string) => {
        setSearchValue(value);
        setPagination((prev) => ({ ...prev, current_page: 1 }));
    }, []);

    const handleStatusFilterChange = useCallback((value: string) => {
        setStatusFilter(value);
        setPagination((prev) => ({ ...prev, current_page: 1 }));
    }, []);

    const handleClearAll = useCallback(() => {
        setSearchValue('');
        setStatusFilter('all');
        setPagination((prev) => ({ ...prev, current_page: 1 }));
    }, []);

    const getStatusBadge = (status: string) => {
        const statusMap: { [key: string]: 'success' | 'attention' | 'info' } = {
            active: 'success',
            draft: 'attention',
            archived: 'info',
        };
        return <Badge tone={statusMap[status] || 'info'}>{status.toUpperCase()}</Badge>;
    };

    const filters = [
        {
            key: 'status',
            label: 'Status',
            filter: (
                <Select
                    label="Status"
                    options={[
                        { label: 'All', value: 'all' },
                        { label: 'Active', value: 'active' },
                        { label: 'Draft', value: 'draft' },
                        { label: 'Archived', value: 'archived' },
                    ]}
                    value={statusFilter}
                    onChange={handleStatusFilterChange}
                />
            ),
            shortcut: true,
        },
    ];

    const appliedFilters: any[] = [];
    if (statusFilter !== 'all') {
        appliedFilters.push({
            key: 'status',
            label: `Status: ${statusFilter}`,
            onRemove: () => handleStatusFilterChange('all'),
        });
    }

    if (loading && products.length === 0) {
        return (
            <Page title="Products">
                <div style={{ textAlign: 'center', padding: '50px' }}>
                    <Spinner size="large" />
                </div>
            </Page>
        );
    }

    return (
        <Page title="Products" subtitle={`${pagination.total} products`}>
            <BlockStack gap="400">
                {error && (
                    <Banner title="Error" tone="critical" onDismiss={() => setError(null)}>
                        <p>{error}</p>
                    </Banner>
                )}

                <Card padding="0">
                    <ResourceList
                        resourceName={{ singular: 'product', plural: 'products' }}
                        items={products}
                        loading={loading}
                        filterControl={
                            <Filters
                                queryValue={searchValue}
                                queryPlaceholder="Search products..."
                                filters={filters}
                                appliedFilters={appliedFilters}
                                onQueryChange={handleSearchChange}
                                onQueryClear={() => handleSearchChange('')}
                                onClearAll={handleClearAll}
                            />
                        }
                        renderItem={(item: Product) => {
                            const { id, title, status, vendor, product_type, images } = item;
                            const media = images && images.length > 0 ? (
                                <Thumbnail source={images[0].url} alt={images[0].alt_text || title} />
                            ) : (
                                <Thumbnail source={ImageIcon} alt={title} />
                            );

                            return (
                                <ResourceItem
                                    id={id.toString()}
                                    key={id}
                                    media={media}
                                    accessibilityLabel={`View details for ${title}`}
                                    onClick={() => { }}
                                >
                                    <BlockStack gap="100">
                                        <Text variant="bodyMd" fontWeight="bold" as="h3">
                                            {title}
                                        </Text>
                                        <div style={{ display: 'flex', gap: '8px', alignItems: 'center' }}>
                                            {getStatusBadge(status)}
                                            {vendor && (
                                                <Text as="span" tone="subdued">
                                                    {vendor}
                                                </Text>
                                            )}
                                            {product_type && (
                                                <Text as="span" tone="subdued">
                                                    • {product_type}
                                                </Text>
                                            )}
                                        </div>
                                    </BlockStack>
                                </ResourceItem>
                            );
                        }}
                    />
                </Card>

                {pagination.last_page > 1 && (
                    <div style={{ display: 'flex', justifyContent: 'center', padding: '16px 0' }}>
                        <Pagination
                            hasPrevious={pagination.current_page > 1}
                            onPrevious={() => {
                                setPagination((prev) => ({
                                    ...prev,
                                    current_page: prev.current_page - 1,
                                }));
                            }}
                            hasNext={pagination.current_page < pagination.last_page}
                            onNext={() => {
                                setPagination((prev) => ({
                                    ...prev,
                                    current_page: prev.current_page + 1,
                                }));
                            }}
                        />
                    </div>
                )}
            </BlockStack>
        </Page>
    );
}

export default Products;
