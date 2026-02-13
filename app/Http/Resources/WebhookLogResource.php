<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WebhookLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'attempt_number' => $this->attempt_number,
            'http_status_code' => $this->http_status_code,
            'request_headers' => $this->request_headers,
            'request_body' => $this->request_body,
            'response_headers' => $this->response_headers,
            'response_body' => $this->response_body,
            'duration_ms' => $this->duration_ms,
            'error_message' => $this->error_message,
            'created_at' => $this->created_at,
        ];
    }
}
