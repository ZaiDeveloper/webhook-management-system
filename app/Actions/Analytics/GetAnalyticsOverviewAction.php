<?php

namespace App\Actions\Analytics;

use App\Enums\WebhookStatus;
use App\Models\{Client, WebhookDelivery, WebhookEndpoint, WebhookLog};
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static array run(Client $client)
 */
class GetAnalyticsOverviewAction
{
    use AsAction;

    public function handle(Client $client): array
    {
        // Last 24 hours delivery stats
        $last24h = $this->getLast24HoursStats($client);

        // Failed deliveries requiring attention
        $failedDeliveries = $this->getFailedDeliveries($client);

        // Disabled endpoints
        $disabledEndpoints = $this->getDisabledEndpoints($client);

        // Slowest endpoints by average response time
        $slowestEndpoints = $this->getSlowestEndpoints($client);

        // Most active endpoints by delivery volume
        $mostActiveEndpoints = $this->getMostActiveEndpoints($client);

        return [
            'last_24h' => $last24h,
            'failed_deliveries' => $failedDeliveries,
            'disabled_endpoints' => $disabledEndpoints,
            'slowest_endpoints' => $slowestEndpoints,
            'most_active_endpoints' => $mostActiveEndpoints,
        ];
    }

    private function getLast24HoursStats(Client $client): array
    {
        $deliveriesQuery = WebhookDelivery::query()
            ->whereHas('webhookEndpoint', fn($q) => $q->where('client_id', $client->id))
            ->where('created_at', '>=', now()->subDay());

        $total = (clone $deliveriesQuery)->count();
        $delivered = (clone $deliveriesQuery)->where('status', WebhookStatus::DELIVERED)->count();
        $failed = (clone $deliveriesQuery)->where('status', WebhookStatus::FAILED)->count();
        $pending = (clone $deliveriesQuery)->where('status', WebhookStatus::PENDING)->count();

        $successRate = $total > 0 ? round(($delivered / $total) * 100, 2) : 0;

        // Average delivery time from logs
        $avgDeliveryTime = WebhookLog::query()
            ->whereHas('webhookDelivery.webhookEndpoint', fn($q) => $q->where('client_id', $client->id))
            ->where('created_at', '>=', now()->subDay())
            ->whereNotNull('duration_ms')
            ->avg('duration_ms');

        return [
            'total_deliveries' => $total,
            'delivered' => $delivered,
            'failed' => $failed,
            'pending' => $pending,
            'success_rate' => $successRate,
            'avg_delivery_time_ms' => round($avgDeliveryTime ?? 0, 2),
        ];
    }

    private function getFailedDeliveries(Client $client): array
    {
        return WebhookDelivery::query()
            ->whereHas('webhookEndpoint', fn($q) => $q->where('client_id', $client->id))
            ->where('status', WebhookStatus::FAILED)
            ->where('created_at', '>=', now()->subDay())
            ->select('id', 'webhook_endpoint_id', 'event_type', 'error_message', 'created_at', 'attempts')
            ->with('webhookEndpoint:id,url')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->toArray();
    }

    private function getDisabledEndpoints(Client $client): array
    {
        return WebhookEndpoint::query()
            ->where('client_id', $client->id)
            ->where('is_active', false)
            ->select('id', 'url', 'consecutive_failures', 'updated_at')
            ->orderBy('updated_at', 'desc')
            ->get()
            ->toArray();
    }

    private function getSlowestEndpoints(Client $client, int $limit = 5): array
    {
        return WebhookLog::query()
            ->selectRaw('webhook_endpoints.id as endpoint_id')
            ->selectRaw('webhook_endpoints.url as endpoint_url')
            ->selectRaw('AVG(webhook_logs.duration_ms) as avg_duration_ms')
            ->selectRaw('COUNT(webhook_logs.id) as total_requests')
            ->join('webhook_deliveries', 'webhook_logs.webhook_delivery_id', '=', 'webhook_deliveries.id')
            ->join('webhook_endpoints', 'webhook_deliveries.webhook_endpoint_id', '=', 'webhook_endpoints.id')
            ->where('webhook_endpoints.client_id', $client->id)
            ->where('webhook_logs.created_at', '>=', now()->subDay())
            ->whereNotNull('webhook_logs.duration_ms')
            ->groupBy('webhook_endpoints.id', 'webhook_endpoints.url')
            ->orderByDesc('avg_duration_ms')
            ->limit($limit)
            ->get()
            ->toArray();
    }

    private function getMostActiveEndpoints(Client $client, int $limit = 5): array
    {
        return WebhookDelivery::query()
            ->select('webhook_endpoint_id')
            ->selectRaw('webhook_endpoints.url as endpoint_url')
            ->selectRaw('COUNT(*) as delivery_count')
            ->selectRaw('SUM(CASE WHEN webhook_deliveries.status = ? THEN 1 ELSE 0 END) as successful_count', [WebhookStatus::DELIVERED->value])
            ->join('webhook_endpoints', 'webhook_deliveries.webhook_endpoint_id', '=', 'webhook_endpoints.id')
            ->where('webhook_endpoints.client_id', $client->id)
            ->where('webhook_deliveries.created_at', '>=', now()->subDay())
            ->groupBy('webhook_endpoint_id', 'webhook_endpoints.url')
            ->orderByDesc('delivery_count')
            ->limit($limit)
            ->get()
            ->toArray();
    }
}
