<?php

namespace App\Actions\Webhook;

use App\Jobs\SendWebhookJob;
use App\Models\{Client, WebhookDelivery};
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use App\Enums\WebhookStatus;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static WebhookDelivery run(Client $client, WebhookDelivery $delivery)
 */
class RetryWebhookDeliveryAction
{
    use AsAction;

    public function handle(Client $client, WebhookDelivery $delivery): WebhookDelivery
    {
        // 1. Verify Ownership
        if ($delivery->webhookEndpoint->client_id !== $client->id) {
            throw new AuthorizationException('Unauthorized access to webhook delivery.');
        }

        // 2. Validate Status
        if ($delivery->status !== WebhookStatus::FAILED) {
            throw ValidationException::withMessages([
                'delivery' => ['Only failed deliveries can be retried.'],
            ]);
        }

        // 3. Reset Delivery
        $delivery->update([
            'status' => WebhookStatus::PENDING,
            'attempts' => 0,
            'error_message' => null,
            'http_status_code' => null,
        ]);

        // 4. Dispatch Job
        SendWebhookJob::dispatch($delivery->id, 0)->onQueue('webhooks');

        return $delivery;
    }
}
