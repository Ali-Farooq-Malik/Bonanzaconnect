<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';

$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Configure main connection (assuming sqlite for local dev, despite .env saying mysql)
config(['database.connections.main' => [
    'driver' => 'sqlite',
    'database' => database_path('database.sqlite'),
    'prefix' => '',
    'foreign_key_constraints' => true,
]]);

$tenant = DB::connection('main')->table('tenants')->where('id', 1)->first();

if (!$tenant) {
    die("Tenant 1 not found in main database.\n");
}

echo "Tenant 1 DB: " . $tenant->db_name . "\n";

// Configure tenant connection
config(['database.connections.tenant' => [
    'driver' => $tenant->db_driver ?? 'sqlite', // Default to sqlite if not specified
    'database' => $tenant->db_name, // This might be a path or a DB name
    'prefix' => '',
    'foreign_key_constraints' => true,
]]);
DB::purge('tenant');
DB::reconnect('tenant');

$orders = DB::connection('tenant')->table('orders')->get();

echo "Total Orders: " . $orders->count() . "\n";

if ($orders->isEmpty()) {
    echo "Creating test order...\n";
    $id = DB::connection('tenant')->table('orders')->insertGetId([
        'id' => 1, // Force ID 1 for testing
        'customer_id' => 1,
        'status' => 'pending',
        'total_price' => 29.99,
        'created_at' => now(),
        'updated_at' => now(),
        'topdawg_order_id' => null,
        'topdawg_status' => null
    ]);
    echo "Created Order ID: $id\n";
} else {
    foreach ($orders as $order) {
        echo "Order ID: {$order->id}, Status: {$order->status}, TD ID: {$order->topdawg_order_id}\n";
    }
}
