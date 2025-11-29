<?php

namespace App\Services;

use App\Models\TopDawgSyncLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Http;

class TopDawgService
{
    protected $tenant;
    protected $tenantDb;

    public function __construct($tenant = null)
    {
        $this->tenant = $tenant;
        $this->tenantDb = 'tenant'; // Connection name set in middleware
    }

    /**
     * Sync products from TopDawg to BonanzaConnect
     *
     * @param array $products Array of product data from TopDawg
     * @return array Result with success count and errors
     */
    public function syncProducts(array $products): array
    {
        $results = [
            'success' => [],
            'failed' => [],
            'synced_count' => 0,
            'failed_count' => 0,
        ];

        if (empty($products)) {
            return $results;
        }

        foreach ($products as $productData) {
            try {
                $tdid = $productData['tdid'] ?? null;

                if (!$tdid) {
                    $results['failed'][] = [
                        'product' => $productData,
                        'error' => 'Missing TDID'
                    ];
                    $results['failed_count']++;
                    continue;
                }

                // Check if product already exists
                $existingProduct = DB::connection($this->tenantDb)
                    ->table('products')
                    ->where('tdid', $tdid)
                    ->first();

                if ($existingProduct) {
                    // Update existing product
                    $updated = $this->updateProduct($existingProduct->id, $productData);
                    if ($updated) {
                        $results['success'][] = [
                            'tdid' => $tdid,
                            'product_id' => $existingProduct->id,
                            'action' => 'updated'
                        ];
                        $results['synced_count']++;
                    }
                } else {
                    // Create new product
                    $productId = $this->createProduct($productData);
                    if ($productId) {
                        $results['success'][] = [
                            'tdid' => $tdid,
                            'product_id' => $productId,
                            'action' => 'created'
                        ];
                        $results['synced_count']++;
                    }
                }

                // Log success
                TopDawgSyncLog::logSuccess(
                    TopDawgSyncLog::SYNC_TYPE_PRODUCT,
                    TopDawgSyncLog::DIRECTION_INBOUND,
                    $existingProduct->id ?? $productId ?? null,
                    $tdid,
                    $productData,
                    ['action' => $existingProduct ? 'updated' : 'created'],
                    '200'
                );

            } catch (\Exception $e) {
                $results['failed'][] = [
                    'tdid' => $tdid ?? 'unknown',
                    'product' => $productData,
                    'error' => $e->getMessage()
                ];
                $results['failed_count']++;

                // Log failure
                TopDawgSyncLog::logFailure(
                    TopDawgSyncLog::SYNC_TYPE_PRODUCT,
                    TopDawgSyncLog::DIRECTION_INBOUND,
                    $e->getMessage(),
                    null,
                    $tdid ?? null,
                    $productData,
                    null,
                    '500'
                );

                Log::error('TopDawg product sync failed', [
                    'tdid' => $tdid ?? 'unknown',
                    'error' => $e->getMessage(),
                    'trace' => $e->getTraceAsString()
                ]);
            }
        }

        return $results;
    }

    /**
     * Create a new product in tenant database
     */
    protected function createProduct(array $productData): ?int
    {
        // Map TopDawg field names to our database field names
        $mappedData = $this->mapTopDawgFields($productData);

        $productId = DB::connection($this->tenantDb)->table('products')->insertGetId([
            'seller_id' => 0, // TopDawg as supplier
            'sku' => $mappedData['sku'] ?? $mappedData['tdid'],
            'name' => $mappedData['name'],
            'description' => $mappedData['description'],
            'image' => $mappedData['image'],

            // TopDawg specific fields
            'tdid' => $mappedData['tdid'],
            'upc' => $mappedData['upc'],
            'brand' => $mappedData['brand'],
            'department' => $mappedData['department'],
            'section' => $mappedData['section'],
            'category' => $mappedData['category'],
            'pack_of' => $mappedData['pack_of'],
            'quantity_initial' => $mappedData['quantity_initial'],
            'international_shipping' => $mappedData['international_shipping'],
            'weight' => $mappedData['weight'],
            'dimensions' => $mappedData['dimensions'],
            'product_images' => $mappedData['product_images'],
            'channel_restrictions' => $mappedData['channel_restrictions'],
            'msrp' => $mappedData['msrp'],
            'product_updated_at' => $mappedData['product_updated_at'],

            'topdawg_synced_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Create variant if variant data exists
        if (isset($mappedData['cost_price']) || isset($mappedData['sales_price']) || isset($mappedData['quantity'])) {
            $this->createProductVariant($productId, $mappedData);
        }

        return $productId;
    }

    /**
     * Update an existing product
     */
    protected function updateProduct(int $productId, array $productData): bool
    {
        // Map TopDawg field names to our database field names
        $mappedData = $this->mapTopDawgFields($productData);

        $updateData = [
            'name' => $mappedData['name'],
            'description' => $mappedData['description'],
            'image' => $mappedData['image'],

            // TopDawg specific fields
            'upc' => $mappedData['upc'],
            'brand' => $mappedData['brand'],
            'department' => $mappedData['department'],
            'section' => $mappedData['section'],
            'category' => $mappedData['category'],
            'pack_of' => $mappedData['pack_of'],
            'quantity_initial' => $mappedData['quantity_initial'],
            'international_shipping' => $mappedData['international_shipping'],
            'weight' => $mappedData['weight'],
            'dimensions' => $mappedData['dimensions'],
            'product_images' => $mappedData['product_images'],
            'channel_restrictions' => $mappedData['channel_restrictions'],
            'msrp' => $mappedData['msrp'],
            'product_updated_at' => $mappedData['product_updated_at'],

            'topdawg_synced_at' => now(),
            'updated_at' => now(),
        ];

        $updated = DB::connection($this->tenantDb)
            ->table('products')
            ->where('id', $productId)
            ->update($updateData);

        // Update or create variant
        if (isset($mappedData['cost_price']) || isset($mappedData['sales_price']) || isset($mappedData['quantity'])) {
            $this->updateOrCreateProductVariant($productId, $mappedData);
        }

        return $updated > 0;
    }

    /**
     * Map TopDawg API field names to BonanzaConnect database field names
     * Handles both TopDawg's field names and our internal field names
     */
    protected function mapTopDawgFields(array $productData): array
    {
        return [
            // Core identifiers
            'tdid' => $productData['tdid'],
            'upc' => $productData['upc'] ?? null,
            'sku' => $productData['sku'] ?? $productData['tdid'],

            // Product info (handle both field name formats)
            'name' => $productData['name'] ?? $productData['product_name'] ?? 'Unnamed Product',
            'description' => $productData['description'] ?? null,

            // Classification
            'brand' => $productData['brand'] ?? null,
            'department' => $productData['department'] ?? null,
            'section' => $productData['section'] ?? null,
            'category' => $productData['category'] ?? null,

            // Pricing (TopDawg sends "cost", we store as "cost_price")
            'cost_price' => $productData['cost_price'] ?? $productData['cost'] ?? null,
            'sales_price' => $productData['sales_price'] ?? null,
            'msrp' => $productData['msrp'] ?? null,

            // Inventory (TopDawg sends "qty_available", we use "quantity")
            'quantity' => $productData['quantity'] ?? $productData['qty_available'] ?? null,
            'quantity_initial' => $productData['quantity_initial'] ?? $productData['qty_available'] ?? null,
            'pack_of' => $productData['pack_of'] ?? 1,

            // Shipping
            'international_shipping' => isset($productData['international_shipping'])
                ? strtolower($productData['international_shipping'])
                : 'no',
            'weight' => $productData['weight'] ?? null,
            'dimensions' => isset($productData['dimensions']) && is_array($productData['dimensions'])
                ? json_encode($productData['dimensions'])
                : null,

            // Images (handle both "images" and "product_images")
            'image' => isset($productData['images']) && is_array($productData['images'])
                ? json_encode($productData['images'])
                : (isset($productData['product_images']) && is_array($productData['product_images'])
                    ? json_encode($productData['product_images'])
                    : ($productData['image'] ?? null)),
            'product_images' => isset($productData['product_images']) && is_array($productData['product_images'])
                ? json_encode($productData['product_images'])
                : (isset($productData['images']) && is_array($productData['images'])
                    ? json_encode($productData['images'])
                    : null),

            // Restrictions
            'channel_restrictions' => isset($productData['channel_restrictions']) && is_array($productData['channel_restrictions'])
                ? json_encode($productData['channel_restrictions'])
                : (isset($productData['no_channel_restrictions']) && is_array($productData['no_channel_restrictions'])
                    ? json_encode($productData['no_channel_restrictions'])
                    : null),

            // Metadata
            'variant_group_id' => $productData['variant_group_id'] ?? null,
            'product_updated_at' => isset($productData['product_updated_at'])
                ? $productData['product_updated_at']
                : (isset($productData['updated_at']) ? $productData['updated_at'] : null),
        ];
    }

    /**
     * Create product variant
     */
    protected function createProductVariant(int $productId, array $productData): ?int
    {
        return DB::connection($this->tenantDb)->table('product_variants')->insertGetId([
            'p_id' => $productId,
            'seller_id' => 0,
            'smp_id' => 0,
            'sku' => $productData['sku'] ?? $productData['tdid'],
            'name' => $productData['name'] ?? $productData['product_name'] ?? 'Unnamed Variant',
            'cost_price' => $productData['cost_price'] ?? $productData['cost'] ?? 0,
            'sales_price' => $productData['sales_price'] ?? $productData['price'] ?? 0,
            'tdid' => $productData['tdid'],
            'variant_group_id' => $productData['variant_group_id'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /**
     * Update or create product variant
     */
    protected function updateOrCreateProductVariant(int $productId, array $productData): void
    {
        $existingVariant = DB::connection($this->tenantDb)
            ->table('product_variants')
            ->where('p_id', $productId)
            ->where('tdid', $productData['tdid'])
            ->first();

        if ($existingVariant) {
            // Update existing variant
            DB::connection($this->tenantDb)
                ->table('product_variants')
                ->where('id', $existingVariant->id)
                ->update([
                    'name' => $productData['name'] ?? $productData['product_name'] ?? $existingVariant->name,
                    'cost_price' => $productData['cost_price'] ?? $productData['cost'] ?? $existingVariant->cost_price,
                    'sales_price' => $productData['sales_price'] ?? $productData['price'] ?? $existingVariant->sales_price,
                    'variant_group_id' => $productData['variant_group_id'] ?? $existingVariant->variant_group_id,
                    'updated_at' => now(),
                ]);
        } else {
            // Create new variant
            $this->createProductVariant($productId, $productData);
        }
    }

    /**
     * Update inventory quantities
     *
     * @param array $updates Array of ['tdid' => 'xxx', 'quantity' => 100]
     * @return array Result with success and failure counts
     */
    public function updateInventory(array $updates): array
    {
        $results = [
            'success' => [],
            'failed' => [],
            'updated_count' => 0,
            'failed_count' => 0,
        ];

        if (empty($updates)) {
            return $results;
        }

        foreach ($updates as $update) {
            try {
                $tdid = $update['tdid'] ?? null;
                $quantity = $update['quantity'] ?? 0;

                if (!$tdid) {
                    $results['failed'][] = [
                        'error' => 'Missing TDID',
                        'data' => $update
                    ];
                    $results['failed_count']++;
                    continue;
                }

                // Update product_inventories table
                $productVariant = DB::connection($this->tenantDb)
                    ->table('product_variants')
                    ->where('tdid', $tdid)
                    ->first();

                if (!$productVariant) {
                    $results['failed'][] = [
                        'tdid' => $tdid,
                        'error' => 'Product variant not found'
                    ];
                    $results['failed_count']++;
                    continue;
                }

                // Check if inventory record exists
                $inventoryExists = DB::connection($this->tenantDb)
                    ->table('product_inventories')
                    ->where('pv_id', $productVariant->id)
                    ->exists();

                if ($inventoryExists) {
                    // Update existing inventory
                    DB::connection($this->tenantDb)
                        ->table('product_inventories')
                        ->where('pv_id', $productVariant->id)
                        ->update([
                            'quantity' => $quantity,
                            'updated_at' => now(),
                        ]);
                } else {
                    // Create new inventory record
                    DB::connection($this->tenantDb)
                        ->table('product_inventories')
                        ->insert([
                            'pv_id' => $productVariant->id,
                            'quantity' => $quantity,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                }

                $results['success'][] = [
                    'tdid' => $tdid,
                    'variant_id' => $productVariant->id,
                    'quantity' => $quantity
                ];
                $results['updated_count']++;

                // Log success
                TopDawgSyncLog::logSuccess(
                    TopDawgSyncLog::SYNC_TYPE_INVENTORY,
                    TopDawgSyncLog::DIRECTION_INBOUND,
                    $productVariant->id,
                    $tdid,
                    $update,
                    ['quantity' => $quantity],
                    '200'
                );

            } catch (\Exception $e) {
                $results['failed'][] = [
                    'tdid' => $tdid ?? 'unknown',
                    'error' => $e->getMessage()
                ];
                $results['failed_count']++;

                // Log failure
                TopDawgSyncLog::logFailure(
                    TopDawgSyncLog::SYNC_TYPE_INVENTORY,
                    TopDawgSyncLog::DIRECTION_INBOUND,
                    $e->getMessage(),
                    null,
                    $tdid ?? null,
                    $update,
                    null,
                    '500'
                );

                Log::error('TopDawg inventory update failed', [
                    'tdid' => $tdid ?? 'unknown',
                    'error' => $e->getMessage()
                ]);
            }
        }

        return $results;
    }



    /**
     * Update order fulfillment information
     *
     * @param string $orderReference BC order ID or reference
     * @param array $fulfillmentData Tracking, status, carrier info
     * @return array Result
     */
    public function updateFulfillment(string $orderReference, array $fulfillmentData): array
    {
        try {
            // Find order by internal ID or metadata
            $order = DB::connection($this->tenantDb)
                ->table('orders')
                ->where('id', $orderReference)
                ->orWhere('mp_order_id', $orderReference)
                ->first();

            if (!$order) {
                TopDawgSyncLog::logFailure(
                    TopDawgSyncLog::SYNC_TYPE_FULFILLMENT,
                    TopDawgSyncLog::DIRECTION_INBOUND,
                    'Order not found',
                    $orderReference,
                    null,
                    $fulfillmentData,
                    null,
                    '404'
                );

                return [
                    'success' => false,
                    'error' => 'Order not found',
                    'order_reference' => $orderReference
                ];
            }

            // Update order with fulfillment data
            DB::connection($this->tenantDb)
                ->table('orders')
                ->where('id', $order->id)
                ->update([
                    'topdawg_fulfillment' => json_encode($fulfillmentData),
                    'topdawg_status' => $fulfillmentData['status'] ?? 'shipped',
                    'updated_at' => now(),
                ]);

            // Update order status based on fulfillment status
            $newStatus = $this->mapFulfillmentStatusToOrderStatus($fulfillmentData['status'] ?? 'shipped');
            if ($newStatus) {
                DB::connection($this->tenantDb)
                    ->table('orders')
                    ->where('id', $order->id)
                    ->update(['status' => $newStatus]);
            }

            // Log success
            TopDawgSyncLog::logSuccess(
                TopDawgSyncLog::SYNC_TYPE_FULFILLMENT,
                TopDawgSyncLog::DIRECTION_INBOUND,
                $order->id,
                null,
                $fulfillmentData,
                ['order_id' => $order->id, 'status' => $newStatus],
                '200'
            );

            return [
                'success' => true,
                'order_id' => $order->id,
                'fulfillment_status' => $fulfillmentData['status'] ?? 'shipped'
            ];

        } catch (\Exception $e) {
            TopDawgSyncLog::logFailure(
                TopDawgSyncLog::SYNC_TYPE_FULFILLMENT,
                TopDawgSyncLog::DIRECTION_INBOUND,
                $e->getMessage(),
                $orderReference,
                null,
                $fulfillmentData,
                null,
                '500'
            );

            Log::error('TopDawg fulfillment update failed', [
                'order_reference' => $orderReference,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage(),
                'order_reference' => $orderReference
            ];
        }
    }

    /**
     * Map TopDawg fulfillment status to BC order status
     */
    protected function mapFulfillmentStatusToOrderStatus(string $fulfillmentStatus): ?string
    {
        $statusMap = [
            'pending' => 'pending',
            'processing' => 'processing',
            'shipped' => 'shipped',
            'delivered' => 'completed',
            'cancelled' => 'cancelled',
            'failed' => 'failed',
        ];

        return $statusMap[$fulfillmentStatus] ?? null;
    }

    /**
     * Push order to TopDawg API
     *
     * @param object $order Order object from BC database
     * @param object $tenant Tenant object with TopDawg config
     * @return array Result
     */
    public function pushOrderToTopDawg(object $order, object $tenant): array
    {
        try {
            // Get TopDawg bearer token from tenant config
            $topDawgConfig = json_decode($tenant->topdawg_config, true);
            $bearerToken = $topDawgConfig['bearer_token'] ?? null;

            if (!$bearerToken) {
                throw new \Exception('TopDawg bearer token not configured for tenant');
            }

            // Get order items
            $orderItems = DB::connection($this->tenantDb)
                ->table('order_items')
                ->where('order_id', $order->id)
                ->get();

            // Get customer info
            $customer = DB::connection($this->tenantDb)
                ->table('customers')
                ->where('id', $order->customer_id)
                ->first();

            // Build TopDawg order payload
            $payload = [
                'api_aggregator' => 'bonanza_connect',
                'metadata' => json_encode([
                    'bc_order_id' => $order->id,
                    'tenant_code' => $tenant->code,
                    'mp_order_id' => $order->mp_order_id,
                ]),
                'customer' => [
                    'first_name' => $customer->first_name ?? 'Customer',
                    'last_name' => $customer->last_name ?? '',
                    'phone' => $customer->phone ?? '0000000000',
                ],
                'address_to' => [
                    'address_1' => $customer->address_line1 ?? '',
                    'address_2' => $customer->address_line2 ?? '',
                    'city' => $customer->city ?? '',
                    'state_code' => $customer->state_code ?? '',
                    'country_code' => $customer->country_code ?? 'US',
                    'zip_code' => $customer->zip_code ?? '',
                ],
                'transactions' => [],
            ];

            // Add order items with TDIDs
            foreach ($orderItems as $item) {
                $variant = DB::connection($this->tenantDb)
                    ->table('product_variants')
                    ->where('id', $item->pv_id)
                    ->first();

                if ($variant && $variant->tdid) {
                    $payload['transactions'][] = [
                        'tdid' => $variant->tdid,
                        'quantity' => $item->quantity,
                    ];
                }
            }

            if (empty($payload['transactions'])) {
                throw new \Exception('No TopDawg products found in order');
            }

            // Call TopDawg API
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $bearerToken,
                'Content-Type' => 'application/json',
            ])->post('https://topdawg.com/api/TDApi/ResellerOrder/create', $payload);

            if ($response->successful()) {
                $responseData = $response->json();

                // Update order with TopDawg order ID
                DB::connection($this->tenantDb)
                    ->table('orders')
                    ->where('id', $order->id)
                    ->update([
                        'topdawg_order_id' => $responseData['order_id'] ?? null,
                        'topdawg_status' => 'pending',
                        'updated_at' => now(),
                    ]);

                // Log success
                TopDawgSyncLog::logSuccess(
                    TopDawgSyncLog::SYNC_TYPE_ORDER,
                    TopDawgSyncLog::DIRECTION_OUTBOUND,
                    $order->id,
                    null,
                    $payload,
                    $responseData,
                    (string)$response->status()
                );

                return [
                    'success' => true,
                    'topdawg_order_id' => $responseData['order_id'] ?? null,
                    'message' => 'Order pushed to TopDawg successfully'
                ];
            } else {
                throw new \Exception('TopDawg API error: ' . $response->body());
            }

        } catch (\Exception $e) {
            // Log failure
            TopDawgSyncLog::logFailure(
                TopDawgSyncLog::SYNC_TYPE_ORDER,
                TopDawgSyncLog::DIRECTION_OUTBOUND,
                $e->getMessage(),
                $order->id ?? null,
                null,
                $payload ?? null,
                null,
                '500'
            );

            Log::error('Failed to push order to TopDawg', [
                'order_id' => $order->id ?? null,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }
}
