// Update Tenant 1 configuration in main DB
$tenant = DB::connection('mysql')->table('tenants')->where('id', 1)->first();
if ($tenant) {
    DB::connection('mysql')->table('tenants')->where('id', 1)->update([
        'topdawg_config' => json_encode(['bearer_token' => 'test_bearer_token']),
        'topdawg_enabled' => 1
    ]);
    echo "Updated Tenant 1 configuration.\n";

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

    // Update Order 1 with tracking info
    DB::connection('tenant')->table('orders')->where('id', 1)->update([
        'topdawg_order_id' => 'TD-ORDER-1',
        'topdawg_status' => 'shipped',
        'topdawg_fulfillment' => json_encode([
            'status' => 'shipped',
            'tracking_number' => 'TRACK123',
            'carrier' => 'UPS',
            'shipped_at' => now()->toIso8601String()
        ])
    ]);
    echo "Updated Order 1 with tracking info.\n";
} else {
    echo "Tenant 1 not found.\n";
}
exit;
