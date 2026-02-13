<?php

namespace App\Console\Commands\Webhooks;

use Illuminate\Console\Command;
use App\Models\WebhookDelivery;
use App\Enums\WebhookStatus;
use App\Jobs\SendWebhookJob;

class RetryWebhookCommand extends Command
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
    protected $signature = 'webhooks:retry {delivery_id}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Retry a specific webhook delivery';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $deliveryId = $this->argument('delivery_id');
        $delivery = WebhookDelivery::find($deliveryId);

        if (! $delivery) {
            $this->error("Webhook delivery ID {$deliveryId} not found.");
            return;
        }

        $this->info("Retrying webhook delivery {$deliveryId}...");

        $delivery->update([
            'status' => WebhookStatus::PENDING,
            'attempts' => 0,
            'error_message' => null,
            'http_status_code' => null,
        ]);

        SendWebhookJob::dispatch($delivery->id, 0)->onQueue('webhooks');

        $this->info('Webhook delivery queued for retry.');
    }
}
