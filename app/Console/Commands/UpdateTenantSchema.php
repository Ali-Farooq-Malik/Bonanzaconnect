<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

class UpdateTenantSchema extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:update-schema';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update tenant database schema with TopDawg columns';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Updating tenant database schemas...');

        try {
            // Fetch all tenants from the main database
            $tenants = DB::connection('mysql')->table('tenants')->get();

            if ($tenants->isEmpty()) {
                $this->error('No tenants found in the main database.');
                return;
            }

            foreach ($tenants as $tenant) {
                $this->info("Processing tenant ID: {$tenant->id}");

                if (!$tenant->db_name) {
                    $this->warn("Skipping tenant {$tenant->id}: No database name configured.");
                    continue;
                }

                // Configure tenant connection
                config(['database.connections.tenant' => [
                    'driver' => $tenant->db_driver ?? 'mysql',
                    'host' => $tenant->db_host ?? env('DB_HOST', '127.0.0.1'),
                    'port' => $tenant->db_port ?? env('DB_PORT', '3306'),
                    'database' => $tenant->db_name,
                    'username' => $tenant->db_username ?? env('DB_USERNAME', 'root'),
                    'password' => $tenant->db_password ?? env('DB_PASSWORD', ''),
                    'charset' => 'utf8mb4',
                    'collation' => 'utf8mb4_unicode_ci',
                    'prefix' => '',
                    'strict' => true,
                    'engine' => null,
                ]]);

                DB::purge('tenant');
                DB::reconnect('tenant');

                try {
                    $schema = Schema::connection('tenant');

                    if ($schema->hasTable('orders')) {
                        $schema->table('orders', function (Blueprint $table) use ($schema) {
                            if (!$schema->hasColumn('orders', 'topdawg_order_id')) {
                                $table->string('topdawg_order_id')->nullable()->after('id');
                                $this->info('  - Added topdawg_order_id column');
                            }
                            if (!$schema->hasColumn('orders', 'topdawg_status')) {
                                $table->string('topdawg_status')->nullable()->after('topdawg_order_id');
                                $this->info('  - Added topdawg_status column');
                            }
                            if (!$schema->hasColumn('orders', 'topdawg_fulfillment')) {
                                $table->json('topdawg_fulfillment')->nullable()->after('topdawg_status');
                                $this->info('  - Added topdawg_fulfillment column');
                            }
                        });
                        $this->info("  - Schema updated successfully.");
                    } else {
                        $this->error("  - Orders table not found in tenant database '{$tenant->db_name}'.");
                    }
                } catch (\Exception $e) {
                    $this->error("  - Failed to update schema for tenant {$tenant->id}: " . $e->getMessage());
                }
            }

        } catch (\Exception $e) {
            $this->error('Failed to fetch tenants: ' . $e->getMessage());
        }
    }
}
