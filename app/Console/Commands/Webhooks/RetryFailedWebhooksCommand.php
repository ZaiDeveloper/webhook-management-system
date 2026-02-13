<?php

namespace App\Console\Commands\Webhooks;

use Illuminate\Console\Command;
use App\Models\WebhookDelivery;
use App\Enums\WebhookStatus;
use App\Jobs\SendWebhookJob;

class RetryFailedWebhooksCommand extends Command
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
    protected $signature = 'webhooks:retry-failed';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Retry all failed webhook deliveries';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Retrying failed webhooks...');

        $failedDeliveries = WebhookDelivery::where('status', WebhookStatus::FAILED)->get();

        if ($failedDeliveries->isEmpty()) {
            $this->info('No failed webhooks found.');
            return;
        }

        $bar = $this->output->createProgressBar($failedDeliveries->count());
        $bar->start();

        foreach ($failedDeliveries as $delivery) {
            $delivery->update([
                'status' => WebhookStatus::PENDING,
                'attempts' => 0,
                'error_message' => null,
                'http_status_code' => null,
            ]);

            SendWebhookJob::dispatch($delivery->id, 0)->onQueue('webhooks');
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info('All failed webhooks have been queued for retry.');
    }
}
