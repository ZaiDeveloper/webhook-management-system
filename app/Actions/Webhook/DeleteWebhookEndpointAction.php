<?php

namespace App\Actions\Webhook;

use App\Models\WebhookEndpoint;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static void run(WebhookEndpoint $webhookEndpoint)
 */
class DeleteWebhookEndpointAction
{
    use AsAction;

    public function handle(WebhookEndpoint $webhookEndpoint): void
    {
        $webhookEndpoint->delete();
    }
}
