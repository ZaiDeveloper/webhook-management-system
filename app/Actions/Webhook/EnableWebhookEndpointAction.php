<?php

namespace App\Actions\Webhook;

use App\Models\WebhookEndpoint;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static WebhookEndpoint run(WebhookEndpoint $webhookEndpoint)
 */
class EnableWebhookEndpointAction
{
    use AsAction;

    public function handle(WebhookEndpoint $webhookEndpoint): WebhookEndpoint
    {
        $webhookEndpoint->update([
            'is_active' => true,
            'consecutive_failures' => 0,
        ]);

        return $webhookEndpoint->fresh();
    }
}
