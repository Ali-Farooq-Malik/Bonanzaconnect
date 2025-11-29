<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\TopDawgService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class TopDawgController extends Controller
{
    protected $topDawgService;

    public function __construct(TopDawgService $topDawgService)
    {
        $this->topDawgService = $topDawgService;
    }

    /**
     * Sync products from TopDawg to BonanzaConnect
     * 
     * POST /api/v1/topdawg/products/sync
     */
    public function syncProducts(Request $request): JsonResponse
    {
        // 1. Validate Input
        $validator = Validator::make($request->all(), [
            'products' => 'required|array',
            'products.*.tdid' => 'required|string',
            'products.*.name' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // 2. Process Request via Service
            $result = $this->topDawgService->syncProducts($request->input('products'));

            // 3. Return Standardized Success Response
            return response()->json([
                'success' => true,
                'message' => 'Product sync completed successfully',
                'data' => $result
            ], 200);

        } catch (\Exception $e) {
            // 4. Handle Unexpected Errors
            Log::error('TopDawg Product Sync Failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'An error occurred during product sync',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update inventory quantities
     * 
     * POST /api/v1/topdawg/inventory/update
     */
    public function updateInventory(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'updates' => 'required|array',
            'updates.*.tdid' => 'required|string',
            'updates.*.quantity' => 'required|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $result = $this->topDawgService->updateInventory($request->input('updates'));

            return response()->json([
                'success' => true,
                'message' => 'Inventory update completed successfully',
                'data' => $result
            ], 200);

        } catch (\Exception $e) {
            Log::error('TopDawg Inventory Update Failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'An error occurred during inventory update',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update order fulfillment
     * 
     * POST /api/v1/topdawg/fulfillment/update
     */
    public function updateFulfillment(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'order_reference' => 'required|string',
            'status' => 'required|string|in:shipped,delivered,cancelled,failed,processing',
            'tracking_number' => 'nullable|string',
            'carrier' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'error' => $validator->errors()
            ], 422);
        }

        try {
            $result = $this->topDawgService->updateFulfillment(
                $request->input('order_reference'),
                $request->all()
            );

            return response()->json([
                'success' => true,
                'message' => 'Fulfillment updated successfully',
                'data' => $result
            ], 200);

        } catch (\Exception $e) {
            Log::error('TopDawg Fulfillment Update Failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'An error occurred during fulfillment update',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cancel order fulfillment
     * 
     * POST /api/v1/topdawg/fulfillment/cancel
     */
    public function cancelFulfillment(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'order_reference' => 'required|string',
            'reason' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Logic for cancellation would go here in service
            // For now returning mock success as per existing implementation
            
            return response()->json([
                'success' => true,
                'message' => 'Order cancelled successfully',
                'data' => [
                    'order_reference' => $request->input('order_reference'),
                    'status' => 'cancelled'
                ]
            ], 200);

        } catch (\Exception $e) {
            Log::error('TopDawg Fulfillment Cancel Failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'An error occurred during cancellation',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Delete products
     * 
     * POST /api/v1/topdawg/products/delete
     */
    public function deleteProducts(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'tdids' => 'required|array',
            'tdids.*' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $tdids = $request->input('tdids');
            $deletedCount = 0;
            $failedCount = 0;
            $results = [
                'deleted' => [],
                'failed' => [],
            ];

            foreach ($tdids as $tdid) {
                try {
                    // Find product by TDID
                    $product = DB::connection('tenant')
                        ->table('products')
                        ->where('tdid', $tdid)
                        ->first();

                    if ($product) {
                        // Delete related variants
                        DB::connection('tenant')
                            ->table('product_variants')
                            ->where('p_id', $product->id)
                            ->delete();

                        // Delete product
                        DB::connection('tenant')
                            ->table('products')
                            ->where('id', $product->id)
                            ->delete();

                        $deletedCount++;
                        $results['deleted'][] = $tdid;

                        Log::info("Deleted product with TDID: {$tdid}");
                    } else {
                        $failedCount++;
                        $results['failed'][] = [
                            'tdid' => $tdid,
                            'reason' => 'Product not found'
                        ];
                    }
                } catch (\Exception $e) {
                    $failedCount++;
                    $results['failed'][] = [
                        'tdid' => $tdid,
                        'reason' => $e->getMessage()
                    ];
                    Log::error("Failed to delete product {$tdid}: " . $e->getMessage());
                }
            }
            
            return response()->json([
                'success' => true,
                'message' => "Deleted {$deletedCount} products successfully",
                'data' => [
                    'deleted_count' => $deletedCount,
                    'failed_count' => $failedCount,
                    'details' => $results
                ]
            ], 200);

        } catch (\Exception $e) {
            Log::error('TopDawg Product Delete Failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'An error occurred during product deletion',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Enable TopDawg integration for tenant
     * 
     * POST /api/v1/topdawg/connection/enable
     * Requires: tenant_id in request body
     */
    public function enableConnection(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'tenant_id' => 'required|integer',
            'tenant_code' => 'required|string',
            'db_name' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Generate unique API key
            $apiKey = 'bc_live_' . Str::random(40);
            
            // Update or insert tenant record
            $tenantId = $request->input('tenant_id');
            $affected = \DB::connection('mysql')->table('tenants')
                ->where('id', $tenantId)
                ->update([
                    'topdawg_api_key' => $apiKey,
                    'topdawg_enabled' => 1,
                    'updated_at' => now(),
                ]);

            // If no rows affected, insert new tenant
            if ($affected === 0) {
                \DB::connection('mysql')->table('tenants')->insert([
                    'id' => $tenantId,
                    'code' => $request->input('tenant_code'),
                    'db_name' => $request->input('db_name'),
                    'topdawg_api_key' => $apiKey,
                    'topdawg_enabled' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'TopDawg integration enabled successfully',
                'data' => [
                    'api_key' => $apiKey,
                    'enabled' => true,
                    'tenant_id' => $tenantId,
                    'webhook_urls' => [
                        'products' => url('/api/v1/topdawg/products/sync'),
                        'inventory' => url('/api/v1/topdawg/inventory/update'),
                        'fulfillment' => url('/api/v1/topdawg/fulfillment/update'),
                    ]
                ]
            ], 200);

        } catch (\Exception $e) {
            Log::error('Failed to enable TopDawg integration: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to enable integration',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Configure TopDawg credentials
     * 
     * POST /api/v1/topdawg/connection/configure
     */
    public function configureConnection(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'tenant_id' => 'required|integer',
            'bearer_token' => 'required|string',
            'account_email' => 'required|email',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $tenantId = $request->input('tenant_id');
            
            // Get existing tenant
            $tenant = DB::connection('mysql')->table('tenants')
                ->where('id', $tenantId)
                ->first();

            if (!$tenant) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tenant not found'
                ], 404);
            }

            // Prepare configuration data
            $config = [
                'bearer_token' => $request->input('bearer_token'),
                'account_email' => $request->input('account_email'),
                'auto_sync_inventory' => $request->input('auto_sync_inventory', true),
                'auto_push_orders' => $request->input('auto_push_orders', true),
                'configured_at' => now()->toIso8601String(),
            ];

            // Update tenant with TopDawg configuration
            DB::connection('mysql')->table('tenants')
                ->where('id', $tenantId)
                ->update([
                    'topdawg_config' => json_encode($config),
                    'updated_at' => now(),
                ]);

            return response()->json([
                'success' => true,
                'message' => 'TopDawg configuration saved successfully',
                'data' => [
                    'account_email' => $config['account_email'],
                    'auto_sync_inventory' => $config['auto_sync_inventory'],
                    'auto_push_orders' => $config['auto_push_orders'],
                ]
            ], 200);

        } catch (\Exception $e) {
            Log::error('Failed to configure TopDawg: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to save configuration',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get connection status and sync logs
     * 
     * GET /api/v1/topdawg/connection/status
     */
    public function connectionStatus(Request $request): JsonResponse
    {
        try {
            // Mock status response
            return response()->json([
                'success' => true,
                'data' => [
                    'enabled' => true,
                    'last_sync' => now()->toIso8601String(),
                    'api_key' => 'bc_live_****' . substr('test_key', -4),
                    'sync_stats' => [
                        'total' => 100,
                        'success' => 98,
                        'failed' => 2
                    ]
                ]
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Health check endpoint
     * 
     * GET /api/v1/topdawg/health
     */
    public function health(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'TopDawg API is healthy',
            'timestamp' => now()->toIso8601String(),
            'version' => '1.0.0'
        ]);
    }

    /**
     * Send customer order to TopDawg for fulfillment
     * 
     * POST /api/v1/topdawg/orders
     */
    public function createOrder(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|integer',
            'tenant_id' => 'required|integer',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Get order from database
            $order = DB::connection('tenant')
                ->table('orders')
                ->where('id', $request->input('order_id'))
                ->first();

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found'
                ], 404);
            }

            // Get tenant info
            $tenant = DB::connection('mysql')
                ->table('tenants')
                ->where('id', $request->input('tenant_id'))
                ->first();

            if (!$tenant || !$tenant->topdawg_enabled) {
                return response()->json([
                    'success' => false,
                    'message' => 'TopDawg integration not enabled for this tenant'
                ], 403);
            }

            // Push order to TopDawg
            $result = $this->topDawgService->pushOrderToTopDawg($order, $tenant);

            return response()->json([
                'success' => $result['success'],
                'message' => $result['success'] ? 'Order sent to TopDawg successfully' : 'Failed to send order',
                'data' => $result
            ], $result['success'] ? 200 : 500);

        } catch (\Exception $e) {
            Log::error('Failed to create TopDawg order: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while sending order to TopDawg',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get order status from TopDawg
     * 
     * GET /api/v1/topdawg/orders/{id}
     */
    public function getOrderStatus(Request $request, $id): JsonResponse
    {
        try {
            // Get order from database
            $order = DB::connection('tenant')
                ->table('orders')
                ->where('id', $id)
                ->first();

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found'
                ], 404);
            }

            // Get tenant info for API credentials
            $tenant = DB::connection('mysql')
                ->table('tenants')
                ->where('id', $request->input('tenant_id', 1))
                ->first();

            if (!$tenant || !$tenant->topdawg_config) {
                return response()->json([
                    'success' => false,
                    'message' => 'TopDawg not configured'
                ], 403);
            }

            $config = json_decode($tenant->topdawg_config, true);
            $bearerToken = $config['bearer_token'] ?? null;

            if (!$bearerToken || !$order->topdawg_order_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order not sent to TopDawg yet'
                ], 404);
            }

            // Call TopDawg API to get order status
            $response = Http::withHeaders([
                'Authorization' => 'Bearer ' . $bearerToken,
                'Content-Type' => 'application/json',
            ])->get('https://topdawg.com/api/TDApi/ResellerOrder/' . $order->topdawg_order_id);

            if ($response->successful()) {
                return response()->json([
                    'success' => true,
                    'data' => [
                        'bc_order_id' => $order->id,
                        'topdawg_order_id' => $order->topdawg_order_id,
                        'status' => $order->topdawg_status,
                        'topdawg_response' => $response->json()
                    ]
                ], 200);
            }

            return response()->json([
                'success' => false,
                'message' => 'Failed to get order status from TopDawg',
                'error' => $response->body()
            ], $response->status());

        } catch (\Exception $e) {
            Log::error('Failed to get TopDawg order status: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while fetching order status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get tracking information for an order
     * 
     * GET /api/v1/topdawg/orders/{id}/tracking
     */
    public function getOrderTracking(Request $request, $id): JsonResponse
    {
        try {
            // Get order from database
            $order = DB::connection('tenant')
                ->table('orders')
                ->where('id', $id)
                ->first();

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found'
                ], 404);
            }

            if (!$order->topdawg_fulfillment) {
                return response()->json([
                    'success' => false,
                    'message' => 'No tracking information available'
                ], 404);
            }

            $fulfillment = json_decode($order->topdawg_fulfillment, true);

            return response()->json([
                'success' => true,
                'data' => [
                    'order_id' => $order->id,
                    'topdawg_order_id' => $order->topdawg_order_id,
                    'status' => $order->topdawg_status,
                    'tracking_number' => $fulfillment['tracking_number'] ?? null,
                    'carrier' => $fulfillment['carrier'] ?? null,
                    'shipped_at' => $fulfillment['shipped_at'] ?? null,
                    'estimated_delivery' => $fulfillment['estimated_delivery'] ?? null,
                    'shipping_label_url' => $fulfillment['shipping_label_url'] ?? null,
                ]
            ], 200);

        } catch (\Exception $e) {
            Log::error('Failed to get tracking info: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'An error occurred while fetching tracking information',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Webhook: Receive product updates from TopDawg
     * 
     * POST /api/v1/topdawg/webhook/product-update
     */
    public function webhookProductUpdate(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'products' => 'required|array',
            'products.*.tdid' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Process product updates via the existing sync method
            $result = $this->topDawgService->syncProducts($request->input('products'));

            Log::info('TopDawg webhook: Product update received', [
                'synced_count' => $result['synced_count'],
                'failed_count' => $result['failed_count']
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Product updates processed',
                'data' => $result
            ], 200);

        } catch (\Exception $e) {
            Log::error('TopDawg webhook product update failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to process product updates',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Webhook: Receive order status updates from TopDawg
     * 
     * POST /api/v1/topdawg/webhook/order-status
     */
    public function webhookOrderStatus(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'order_reference' => 'required|string',
            'status' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $orderReference = $request->input('order_reference');
            $status = $request->input('status');

            // Update order status in database
            $updated = DB::connection('tenant')
                ->table('orders')
                ->where('id', $orderReference)
                ->orWhere('topdawg_order_id', $orderReference)
                ->update([
                    'topdawg_status' => $status,
                    'updated_at' => now(),
                ]);

            Log::info('TopDawg webhook: Order status update received', [
                'order_reference' => $orderReference,
                'status' => $status,
                'updated' => $updated
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Order status updated',
                'data' => [
                    'order_reference' => $orderReference,
                    'status' => $status,
                    'updated' => $updated > 0
                ]
            ], 200);

        } catch (\Exception $e) {
            Log::error('TopDawg webhook order status failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to update order status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Webhook: Receive fulfillment updates from TopDawg
     * 
     * POST /api/v1/topdawg/webhook/fulfillment
     */
    public function webhookFulfillment(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'order_reference' => 'required|string',
            'status' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Use existing fulfillment update method
            $result = $this->topDawgService->updateFulfillment(
                $request->input('order_reference'),
                $request->all()
            );

            Log::info('TopDawg webhook: Fulfillment update received', [
                'order_reference' => $request->input('order_reference'),
                'status' => $request->input('status')
            ]);

            return response()->json([
                'success' => $result['success'],
                'message' => 'Fulfillment update processed',
                'data' => $result
            ], 200);

        } catch (\Exception $e) {
            Log::error('TopDawg webhook fulfillment failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to process fulfillment update',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update product prices from TopDawg
     * 
     * POST /api/v1/topdawg/prices/update
     */
    public function updatePrices(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'updates' => 'required|array',
            'updates.*.tdid' => 'required|string',
            'updates.*.cost_price' => 'nullable|numeric|min:0',
            'updates.*.sales_price' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $results = [
                'success' => [],
                'failed' => [],
                'updated_count' => 0,
                'failed_count' => 0,
            ];

            foreach ($request->input('updates') as $update) {
                try {
                    $tdid = $update['tdid'];
                    
                    // Find product variant by TDID
                    $variant = DB::connection('tenant')
                        ->table('product_variants')
                        ->where('tdid', $tdid)
                        ->first();

                    if (!$variant) {
                        $results['failed'][] = [
                            'tdid' => $tdid,
                            'error' => 'Product variant not found'
                        ];
                        $results['failed_count']++;
                        continue;
                    }

                    // Update prices
                    $updateData = ['updated_at' => now()];
                    if (isset($update['cost_price'])) {
                        $updateData['cost_price'] = $update['cost_price'];
                    }
                    if (isset($update['sales_price'])) {
                        $updateData['sales_price'] = $update['sales_price'];
                    }

                    DB::connection('tenant')
                        ->table('product_variants')
                        ->where('id', $variant->id)
                        ->update($updateData);

                    $results['success'][] = [
                        'tdid' => $tdid,
                        'variant_id' => $variant->id,
                        'updated' => true
                    ];
                    $results['updated_count']++;

                } catch (\Exception $e) {
                    $results['failed'][] = [
                        'tdid' => $tdid ?? 'unknown',
                        'error' => $e->getMessage()
                    ];
                    $results['failed_count']++;
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Price update completed',
                'data' => $results
            ], 200);

        } catch (\Exception $e) {
            Log::error('TopDawg price update failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'An error occurred during price update',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
