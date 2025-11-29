<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\TopDawgService;

class SyncTopDawgInventory extends Command
{
    protected $signature = 'topdawg:sync-inventory';
    protected $description = 'Fetch inventory updates from TopDawg';

    protected $service;

    public function __construct(TopDawgService $service)
    {
        parent::__construct();
        $this->service = $service;
    }

    public function handle()
    {
        $this->info('Updating TopDawg inventory...');

        $this->service->cronSyncInventory();

        $this->info('Inventory update complete.');
    }
}
