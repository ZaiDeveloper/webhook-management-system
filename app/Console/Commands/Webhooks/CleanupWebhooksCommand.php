<?php

namespace App\Console\Commands\Webhooks;

use Illuminate\Console\Command;
use App\Models\{WebhookDelivery, WebhookLog};

class CleanupWebhooksCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'webhooks:cleanup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clean up old webhook deliveries and logs';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $days = 30;
        $this->info("Cleaning up webhook data older than {$days} days...");

        $deletedDeliveries = WebhookDelivery::where('created_at', '<', now()->subDays($days))->delete();
        $deletedLogs = WebhookLog::where('created_at', '<', now()->subDays($days))->delete();

        $this->info("Deleted {$deletedDeliveries} deliveries and {$deletedLogs} logs.");
    }
}
