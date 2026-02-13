<?php

namespace App\Actions\Event;

use App\Models\WebhookDelivery;
use App\Models\Client;
use Illuminate\Pagination\LengthAwarePaginator;
use Lorisleiva\Actions\Concerns\AsAction;

class GetEventsAction
{
    use AsAction;

    public function handle(Client $client, int $perPage = 15): LengthAwarePaginator
    {
        return WebhookDelivery::query()
            ->whereHas('webhookEndpoint', function ($query) use ($client) {
                $query->where('client_id', $client->id);
            })
            ->with('webhookEndpoint:id,url,description')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }
}
