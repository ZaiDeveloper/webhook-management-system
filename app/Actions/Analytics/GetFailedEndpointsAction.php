<?php

namespace App\Actions\Analytics;

use App\Enums\WebhookStatus;
use App\Models\{Client, WebhookEndpoint};
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static array run(Client $client)
 */
class GetFailedEndpointsAction
{
    use AsAction;

    public function handle(Client $client): array
    {
        $failedEndpoints = WebhookEndpoint::query()
            ->select('webhook_endpoints.*')
            ->selectRaw('COUNT(webhook_deliveries.id) as total_deliveries')
            ->selectRaw('SUM(CASE WHEN webhook_deliveries.status = ? THEN 1 ELSE 0 END) as failed_count', [WebhookStatus::FAILED->value])
            ->selectRaw('MAX(CASE WHEN webhook_deliveries.status = ? THEN webhook_deliveries.updated_at END) as last_failure_at', [WebhookStatus::FAILED->value])
            ->leftJoin('webhook_deliveries', 'webhook_endpoints.id', '=', 'webhook_deliveries.webhook_endpoint_id')
            ->where('webhook_endpoints.client_id', $client->id)
            ->groupBy('webhook_endpoints.id')
            ->having('failed_count', '>', 0)
            ->orderByDesc('failed_count')
            ->get()
            ->map(function ($endpoint) {
                return [
                    'id' => $endpoint->id,
                    'url' => $endpoint->url,
                    'is_active' => $endpoint->is_active,
                    'consecutive_failures' => $endpoint->consecutive_failures,
                    'total_deliveries' => $endpoint->total_deliveries,
                    'failed_count' => $endpoint->failed_count,
                    'failure_rate' => $endpoint->total_deliveries > 0
                        ? round(($endpoint->failed_count / $endpoint->total_deliveries) * 100, 2)
                        : 0,
                    'last_failure_at' => $endpoint->last_failure_at,
                ];
            })
            ->toArray();

        return [
            'endpoints' => $failedEndpoints,
            'total_count' => count($failedEndpoints),
        ];
    }
}
