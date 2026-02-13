<?php

namespace App\Actions\Webhook;

use App\Models\Client;
use App\Models\WebhookEndpoint;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static array run(Client $client, array $data)
 */
class CreateWebhookEndpointAction
{
    use AsAction;

    public function handle(Client $client, array $data): array
    {
        $secret = 'wh_sec_' . Str::random(32);

        $endpoint = $client->webhookEndpoints()->create([
            'url' => $data['url'],
            'events' => $data['events'],
            'description' => $data['description'] ?? null,
            'metadata' => $data['metadata'] ?? null,
            'secret_hash' => Hash::make($secret),
            'is_active' => true,
        ]);

        return [
            'endpoint' => $endpoint,
            'secret' => $secret,
        ];
    }
}
