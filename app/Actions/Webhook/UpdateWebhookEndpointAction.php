<?php

namespace App\Actions\Webhook;

use App\Models\WebhookEndpoint;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static WebhookEndpoint run(WebhookEndpoint $webhookEndpoint, array $data)
 */
class UpdateWebhookEndpointAction
{
    use AsAction;

    public function handle(WebhookEndpoint $webhookEndpoint, array $data): WebhookEndpoint
    {
        $webhookEndpoint->update($data);

        return $webhookEndpoint->refresh();
    }
}
