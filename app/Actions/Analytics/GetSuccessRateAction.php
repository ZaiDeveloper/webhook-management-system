<?php

namespace App\Actions\Analytics;

use App\Enums\WebhookStatus;
use App\Models\{Client, WebhookDelivery};
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static array run(Client $client, string $period = '7d')
 */
class GetSuccessRateAction
{
    use AsAction;

    public function handle(Client $client, string $period = '7d'): array
    {
        $days = match ($period) {
            '1d' => 1,
            '7d' => 7,
            '30d' => 30,
            default => 7,
        };

        $groupFormat = $days === 1 ? '%Y-%m-%d %H:00:00' : '%Y-%m-%d';

        $stats = WebhookDelivery::query()
            ->whereHas('webhookEndpoint', fn($q) => $q->where('client_id', $client->id))
            ->where('created_at', '>=', now()->subDays($days))
            ->select(DB::raw("DATE_FORMAT(created_at, '{$groupFormat}') as period"))
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as delivered', [WebhookStatus::DELIVERED->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as failed', [WebhookStatus::FAILED->value])
            ->selectRaw('SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as pending', [WebhookStatus::PENDING->value])
            ->groupBy('period')
            ->orderBy('period', 'asc')
            ->get()
            ->map(function ($row) {
                $successRate = $row->total > 0 ? round(($row->delivered / $row->total) * 100, 2) : 0;
                return [
                    'period' => $row->period,
                    'total' => $row->total,
                    'delivered' => $row->delivered,
                    'failed' => $row->failed,
                    'pending' => $row->pending,
                    'success_rate' => $successRate,
                ];
            })
            ->toArray();

        return [
            'period' => $period,
            'data' => $stats,
        ];
    }
}
