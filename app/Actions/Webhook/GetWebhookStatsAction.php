<?php

namespace App\Actions\Webhook;

use App\Enums\WebhookStatus;
use App\Models\{Client, WebhookDelivery, WebhookEndpoint};
use Lorisleiva\Actions\Concerns\AsAction;

class GetWebhookStatsAction
{
    use AsAction;

    public function handle(Client $client): array
    {
        // 1. Deliveries Query
        $deliveriesQuery = WebhookDelivery::query()
            ->whereHas('webhookEndpoint', function ($q) use ($client) {
                $q->where('client_id', $client->id);
            });

        // 2. Count Stats
        $totalDeliveries = (clone $deliveriesQuery)->count();

        $successfulDeliveries = (clone $deliveriesQuery)
            ->where('status', WebhookStatus::DELIVERED)
            ->count();

        $failedDeliveries = (clone $deliveriesQuery)
            ->where('status', WebhookStatus::FAILED)
            ->count();

        $pendingDeliveries = (clone $deliveriesQuery)
            ->where('status', WebhookStatus::PENDING)
            ->count();

        // 3. Success Rate
        $successRate = $totalDeliveries > 0
            ? round(($successfulDeliveries / $totalDeliveries) * 100, 2)
            : 0;

        // 4. Endpoint Stats
        $totalEndpoints = WebhookEndpoint::where('client_id', $client->id)->count();
        $activeEndpoints = WebhookEndpoint::where('client_id', $client->id)
            ->where('is_active', true)
            ->count();

        // 5. Recent Activity
        $recentDeliveries = (clone $deliveriesQuery)
            ->where('created_at', '>=', now()->subDay())
            ->count();

        return [
            'deliveries' => [
                'total' => $totalDeliveries,
                'successful' => $successfulDeliveries,
                'failed' => $failedDeliveries,
                'pending' => $pendingDeliveries,
                'success_rate' => $successRate . '%',
            ],
            'endpoints' => [
                'total' => $totalEndpoints,
                'active' => $activeEndpoints,
                'inactive' => $totalEndpoints - $activeEndpoints,
            ],
            'recent' => [
                'last_24h' => $recentDeliveries,
            ],
        ];
    }
}
