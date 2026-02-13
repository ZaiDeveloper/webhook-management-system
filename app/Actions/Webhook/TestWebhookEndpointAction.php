<?php

namespace App\Actions\Webhook;

use App\Enums\WebhookStatus;
use App\Jobs\SendWebhookJob;
use App\Models\{WebhookDelivery, WebhookEndpoint};
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static WebhookDelivery run(WebhookEndpoint $webhookEndpoint)
 */
class TestWebhookEndpointAction
{
    use AsAction;

    public function handle(WebhookEndpoint $webhookEndpoint): WebhookDelivery
    {
        // Create a test delivery with sample payload
        $delivery = WebhookDelivery::create([
            'id' => Str::uuid(),
            'webhook_endpoint_id' => $webhookEndpoint->id,
            'event_type' => 'test.webhook',
            'payload' => [
                'message' => 'This is a test webhook',
                'timestamp' => now()->toIso8601String(),
                'test' => true,
            ],
            'status' => WebhookStatus::PENDING,
            'attempts' => 0,
        ]);

        // Dispatch the job immediately (sync queue for test)
        SendWebhookJob::dispatch($delivery->id, 1)->onQueue('webhooks');

        return $delivery->fresh();
    }
}
