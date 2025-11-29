$tenant = DB::connection('mysql')->table('tenants')->where('id', 1)->first();
echo "Tenant 1 DB: " . ($tenant ? $tenant->db_name : 'Not Found') . "\n";

if ($tenant) {
    // Configure tenant connection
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
    DB::purge('tenant');
    DB::reconnect('tenant');

    try {
        $columns = Schema::connection('tenant')->getColumnListing('orders');
        echo "Columns in orders table: " . implode(', ', $columns) . "\n";

        $orders = DB::connection('tenant')->table('orders')->get();
        echo "Total Orders: " . $orders->count() . "\n";
        
        if ($orders->isEmpty()) {
            echo "Creating test order...\n";
            // Build insert data based on available columns
            $data = [
                'id' => 1,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
                'topdawg_order_id' => null,
                'topdawg_status' => null,
                // Required fields based on error
                'pstatus' => 'pending',
                'rstatus' => 'pending', 
                'type' => 'online',
                'seller_id' => 1,
                'smp_id' => 1,
                'date' => now()->toDateString(),
                'mp_order_id' => 'TEST-ORDER-001',
                'total_amount' => 29.99,
                'net_amount' => 29.99,
                'tax' => 0,
                'discount' => 0,
                'paid_amount' => 0,
                'credit_amount' => 0,
                'revenue' => 0,
                'sff' => 0,
                'is_manual' => 0,
                'content' => json_encode([])
            ];
            
            if (in_array('customer_id', $columns)) {
                $data['customer_id'] = 1;
            }

            $id = DB::connection('tenant')->table('orders')->insertGetId($data);
            echo "Created Order ID: $id\n";
        } else {
            foreach ($orders as $order) {
                echo "Order ID: {$order->id}\n";
            }
        }
    } catch (\Exception $e) {
        echo "Error accessing tenant DB: " . $e->getMessage() . "\n";
    }
}
exit;
