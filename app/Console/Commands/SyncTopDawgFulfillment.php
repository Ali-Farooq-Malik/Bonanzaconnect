<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\TopDawgService;

class SyncTopDawgFulfillment extends Command
{
    protected $signature = 'topdawg:sync-fulfillment';
    protected $description = 'Fetch order fulfillment updates from TopDawg';

    protected $service;

    public function __construct(TopDawgService $service)
    {
        parent::__construct();
        $this->service = $service;
    }

    public function handle()
    {
        $this->info('Checking TopDawg fulfillment updates...');

        $this->service->cronSyncFulfillment();

        $this->info('Fulfillment sync complete.');
    }
}
