<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WebhookDeliveryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'event_type' => $this->event_type,
            'payload' => $this->payload,
            'status' => $this->status,
            'http_status_code' => $this->http_status_code,
            'attempts' => $this->attempts,
            'next_retry_at' => $this->next_retry_at,
            'last_attempt_at' => $this->last_attempt_at,
            'delivered_at' => $this->delivered_at,
            'error_message' => $this->error_message,
            'endpoint' => new WebhookEndpointResource($this->whenLoaded('webhookEndpoint')),
            'logs' => WebhookLogResource::collection($this->whenLoaded('webhookLogs')),
            'created_at' => $this->created_at,
        ];
    }
}
