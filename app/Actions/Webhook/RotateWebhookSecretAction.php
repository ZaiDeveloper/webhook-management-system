<?php

namespace App\Actions\Webhook;

use App\Models\WebhookEndpoint;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static string run(WebhookEndpoint $webhookEndpoint)
 */
class RotateWebhookSecretAction
{
    use AsAction;

    public function handle(WebhookEndpoint $webhookEndpoint): string
    {
        $secret = 'wh_sec_' . Str::random(32);

        // Store old secret in Redis with 24-hour TTL for dual-secret verification
        $oldSecret = $webhookEndpoint->secret_hash;
        if ($oldSecret) {
            Redis::setex(
                "webhook_old_secret:{$webhookEndpoint->id}",
                86400, // 24 hours in seconds
                $oldSecret
            );
        }

        // Update endpoint with new plaintext secret
        $webhookEndpoint->update([
            'secret_hash' => $secret,
        ]);

        return $secret;
    }
}
