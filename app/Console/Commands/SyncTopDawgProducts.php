<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\TopDawgService;

class SyncTopDawgProducts extends Command
{
    protected $signature = 'topdawg:sync-products';
    protected $description = 'Fetch product list from TopDawg and update database';

    protected $service;

    public function __construct(TopDawgService $service)
    {
        parent::__construct();
        $this->service = $service;
    }

    public function handle()
    {
        $this->info('Syncing TopDawg products...');

        $this->service->cronSyncProducts();

        $this->info('Product sync complete.');
    }
}
