<?php

namespace App\Jobs;

use App\Enums\WebhookStatus;
use App\Models\{WebhookDelivery, WebhookLog};
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\{InteractsWithQueue, SerializesModels};
use Illuminate\Support\Facades\{Http, Mail};
use Illuminate\Support\Str;
use Throwable;
use App\Mail\WebhookEndpointDisabledMail;

class SendWebhookJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     */
    public $tries = 6;

    /**
     * The number of seconds the job can run before timing out.
     */
    public $timeout = 10;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $webhookDeliveryId,
        public int $attempt = 0
    ) {}

    /**
     * Execute the job.
     * 
     * Handles signature generation, HTTP delivery, logging, and retry logic.
     */
    public function handle(): void
    {
        $delivery = WebhookDelivery::with('webhookEndpoint')->find($this->webhookDeliveryId);

        if (!$delivery) {
            // Delivery deleted?
            return;
        }

        $endpoint = $delivery->webhookEndpoint;

        if (!$endpoint || !$endpoint->is_active) {
            $delivery->update(['status' => WebhookStatus::FAILED, 'error_message' => 'Endpoint inactive or deleted']);
            return;
        }

        $payloadJson = json_encode($delivery->payload);
        $timestamp = time();
        $signingSecret = $endpoint->secret_hash;
        $signature = hash_hmac('sha256', $timestamp . '.' . $payloadJson, $signingSecret);

        $headers = [
            'Content-Type' => 'application/json',
            'User-Agent' => 'WebhookSystem/1.0',
            'X-Webhook-ID' => $delivery->id,
            'X-Webhook-Timestamp' => $timestamp,
            'X-Webhook-Signature' => 'sha256=' . $signature,
        ];

        $startTime = microtime(true);
        $response = null;
        $error = null;
        $success = false;
        $statusCode = null;

        try {
            $response = Http::withHeaders($headers)
                ->timeout($this->timeout)
                ->post($endpoint->url, $delivery->payload);

            $statusCode = $response->status();
            $success = $response->successful();
        } catch (Throwable $e) {
            $success = false;
            $error = $e->getMessage();
        }

        // Calculate the total duration of the request in milliseconds
        $duration = (int) ((microtime(true) - $startTime) * 1000);

        // API Log
        WebhookLog::create([
            'webhook_delivery_id' => $delivery->id,
            'attempt_number' => $this->attempts(), // Use job attempt count
            'http_status_code' => $statusCode,
            'request_headers' => $headers,
            'request_body' => $delivery->payload,
            'response_headers' => $response ? $response->headers() : null,
            'response_body' => $response ? Str::limit($response->body(), 1000) : null,
            'duration_ms' => $duration,
            'error_message' => $error,
        ]);

        if ($success) {
            $delivery->update([
                'status' => WebhookStatus::DELIVERED,
                'delivered_at' => now(),
                'http_status_code' => $statusCode,
                'attempts' => $this->attempts(),
            ]);
        } else {
            // Failure logic
            $isClientError = $statusCode >= 400 && $statusCode < 500;

            if ($isClientError) {
                $delivery->update([
                    'status' => WebhookStatus::FAILED,
                    'http_status_code' => $statusCode,
                    'attempts' => $this->attempts(),
                    'error_message' => $error ?? 'Client Error ' . $statusCode,
                ]);
                // Do not throw -> stop retrying
            } else {
                // Retry
                $delivery->update([
                    'attempts' => $this->attempts(),
                    'last_attempt_at' => now(),
                    'http_status_code' => $statusCode,
                    'error_message' => $error,
                ]);

                throw new \Exception($error ?? 'Webhook delivery failed with status ' . $statusCode);
            }
        }
    }

    /**
     * Handle a job failure.
     * 
     * Called when the job has exceeded all retry attempts or encountered a fatal error.
     */
    public function failed(Throwable $exception): void
    {
        $delivery = WebhookDelivery::find($this->webhookDeliveryId);

        if ($delivery) {
            $delivery->update([
                'status' => WebhookStatus::FAILED,
                'error_message' => $exception->getMessage(),
            ]);

            $endpoint = $delivery->webhookEndpoint;
            if ($endpoint) {
                $endpoint->increment('consecutive_failures');
                if ($endpoint->consecutive_failures >= 10) {
                    $endpoint->update(['is_active' => false]);

                    // Send email to client
                    Mail::to($endpoint->client->email)->send(new WebhookEndpointDisabledMail($endpoint));
                }
            }
        }
    }

    /**
     * Calculate the number of seconds to wait before retrying the job.
     * Uses the internal project backoff logic required by the specifications.
     */
    public function backoff(): int
    {
        return $this->calculateBackoff($this->attempts());
    }

    /**
     * Get the delay (in seconds) for a specific attempt number.
     * 
     * Follows the exponential backoff strategy: Immediate, 1m, 5m, 30m, 2h, 6h.
     */
    public function calculateBackoff(int $attempt): int
    {
        $backoffs = [0, 60, 300, 1800, 7200, 21600];
        return $backoffs[min($attempt - 1, count($backoffs) - 1)] ?? 0;
    }
}
