<?php

namespace App\Actions\Event;

use App\Enums\WebhookStatus;
use App\Jobs\SendWebhookJob;
use App\Models\{Client};
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static array run(Client $client, string $event, array $payload)
 */
class TriggerEventAction
{
    use AsAction;

    public function handle(Client $client, string $event, array $payload): array
    {
        // 1. Find all endpoints subscribed to this event (scoped to client)
        $endpoints = $client->webhookEndpoints()
            ->whereJsonContains('events', $event)
            ->where('is_active', true)
            ->get();

        $deliveries = [];

        foreach ($endpoints as $endpoint) {
            // 2. Create WebhookDelivery
            $delivery = $endpoint->webhookDeliveries()->create([
                'event_type' => $event,
                'payload' => $payload,
                'status' => WebhookStatus::PENDING,
                'attempts' => 0,
            ]);

            // 3. Dispatch Job
            SendWebhookJob::dispatch($delivery->id, 0)->onQueue('webhooks');

            $deliveries[] = $delivery->id;
        }

        return [
            'event' => $event,
            'matched_endpoints' => count($deliveries),
            'delivery_ids' => $deliveries,
        ];
    }
}
