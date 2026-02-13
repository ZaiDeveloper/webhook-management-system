<?php

namespace App\Actions\Webhook;

use App\Models\Client;
use App\Models\WebhookDelivery;
use Illuminate\Pagination\LengthAwarePaginator;
use Lorisleiva\Actions\Concerns\AsAction;

class GetWebhookDeliveriesAction
{
    use AsAction;

    public function handle(Client $client, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        return WebhookDelivery::query()
            ->whereHas('webhookEndpoint', function ($query) use ($client) {
                $query->where('client_id', $client->id);
            })
            ->filter($filters)
            ->with(['webhookEndpoint'])
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }
}
