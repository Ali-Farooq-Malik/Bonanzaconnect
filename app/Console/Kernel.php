<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Listen queue every minute
        $schedule->command('listen_queue')
            ->everyMinute()
            ->runInBackground();

        // Fetch new products every 6 hours
        $schedule->command('topdawg:sync-products')->everySixHours();

        // Update inventory every 15 minutes
        $schedule->command('topdawg:sync-inventory')->everyFifteenMinutes();

        // Update fulfillment / shipment every 10 minutes
        $schedule->command('topdawg:sync-fulfillment')->everyTenMinutes();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
