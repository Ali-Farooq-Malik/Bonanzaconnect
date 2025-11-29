<?php

namespace App\Jobs;

use App\Services\TopDawgService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class TopDawgOrderPushJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $orderId;
    protected $tenantId;
    protected $tenantDbName;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 3;

    /**
     * The number of seconds to wait before retrying the job.
     *
     * @var int
     */
    public $backoff = [60, 300, 900]; // 1 min, 5 min, 15 min

    /**
     * Create a new job instance.
     */
    public function __construct(int $orderId, int $tenantId, string $tenantDbName)
    {
        $this->orderId = $orderId;
        $this->tenantId = $tenantId;
        $this->tenantDbName = $tenantDbName;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            // Get tenant from main database
            $tenant = DB::connection('mysql')
                ->table('tenants')
                ->where('id', $this->tenantId)
                ->first();

            if (!$tenant) {
                Log::error('TopDawg order push failed: Tenant not found', [
                    'tenant_id' => $this->tenantId,
                    'order_id' => $this->orderId
                ]);
                return;
            }

            // Check if TopDawg is enabled for this tenant
            if (!$tenant->topdawg_enabled) {
                Log::info('TopDawg is not enabled for this tenant', [
                    'tenant_id' => $this->tenantId,
                    'order_id' => $this->orderId
                ]);
                return;
            }

            // Set up tenant database connection
            config(['database.connections.tenant' => [
                'driver' => $tenant->db_driver ?? 'mysql',
                'host' => $tenant->db_host ?? env('DB_HOST'),
                'port' => $tenant->db_port ?? env('DB_PORT'),
                'database' => $tenant->db_name,
                'username' => $tenant->db_username ?? env('DB_USERNAME'),
                'password' => $tenant->db_password ?? env('DB_PASSWORD'),
                'charset' => 'utf8mb4',
                'collation' => 'utf8mb4_unicode_ci',
                'prefix' => '',
                'strict' => true,
                'engine' => null,
            ]]);

            // Get order from tenant database
            $order = DB::connection('tenant')
                ->table('orders')
                ->where('id', $this->orderId)
                ->first();

            if (!$order) {
                Log::error('TopDawg order push failed: Order not found', [
                    'tenant_id' => $this->tenantId,
                    'order_id' => $this->orderId
                ]);
                return;
            }

            // Check if order has already been pushed to TopDawg
            if ($order->topdawg_order_id) {
                Log::info('Order already pushed to TopDawg', [
                    'tenant_id' => $this->tenantId,
                    'order_id' => $this->orderId,
                    'topdawg_order_id' => $order->topdawg_order_id
                ]);
                return;
            }

            // Check if order has TopDawg products
            $hasTopDawgProducts = DB::connection('tenant')
                ->table('order_items')
                ->join('product_variants', 'order_items.pv_id', '=', 'product_variants.id')
                ->where('order_items.order_id', $this->orderId)
                ->whereNotNull('product_variants.tdid')
                ->exists();

            if (!$hasTopDawgProducts) {
                Log::info('Order has no TopDawg products, skipping', [
                    'tenant_id' => $this->tenantId,
                    'order_id' => $this->orderId
                ]);
                return;
            }

            // Push order to TopDawg
            $topDawgService = new TopDawgService($tenant);
            $result = $topDawgService->pushOrderToTopDawg($order, $tenant);

            if ($result['success']) {
                Log::info('Order successfully pushed to TopDawg', [
                    'tenant_id' => $this->tenantId,
                    'order_id' => $this->orderId,
                    'topdawg_order_id' => $result['topdawg_order_id'] ?? null
                ]);
            } else {
                Log::error('Failed to push order to TopDawg', [
                    'tenant_id' => $this->tenantId,
                    'order_id' => $this->orderId,
                    'error' => $result['error'] ?? 'Unknown error'
                ]);

                // Throw exception to trigger retry
                throw new \Exception($result['error'] ?? 'Failed to push order to TopDawg');
            }

        } catch (\Exception $e) {
            Log::error('TopDawg order push job failed', [
                'tenant_id' => $this->tenantId,
                'order_id' => $this->orderId,
                'error' => $e->getMessage(),
                'attempt' => $this->attempts()
            ]);

            // Re-throw to trigger retry mechanism
            throw $e;
        }
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error('TopDawg order push job permanently failed', [
            'tenant_id' => $this->tenantId,
            'order_id' => $this->orderId,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts()
        ]);

        // TODO: Send notification to admin or create alert
        // TODO: Update order status to indicate TopDawg push failed
    }
}
