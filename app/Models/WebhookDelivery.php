<?php

namespace App\Models;

use App\Enums\WebhookStatus;
use EloquentFilter\Filterable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\{BelongsTo, HasMany};

class WebhookDelivery extends Model
{
    use HasUuids, Filterable;

    protected $guarded = [];

    protected $casts = [
        'payload' => 'array',
        'next_retry_at' => 'datetime',
        'last_attempt_at' => 'datetime',
        'status' => WebhookStatus::class,
        'delivered_at' => 'datetime',
    ];

    public function webhookEndpoint(): BelongsTo
    {
        return $this->belongsTo(WebhookEndpoint::class);
    }

    public function webhookLogs(): HasMany
    {
        return $this->hasMany(WebhookLog::class);
    }
}
