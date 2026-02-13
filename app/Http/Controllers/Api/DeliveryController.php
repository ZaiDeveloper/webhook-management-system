<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\{WebhookDeliveryResource, WebhookLogResource};
use App\Models\WebhookDelivery;
use App\Traits\ApiResponse;
use Illuminate\Http\{JsonResponse, Request};
use Illuminate\Support\Facades\Log;
use Throwable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

use App\Actions\Webhook\{GetWebhookDeliveriesAction, RetryWebhookDeliveryAction};

class DeliveryController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        try {
            $deliveries = GetWebhookDeliveriesAction::run(
                $request->user(),
                $request->only(['status', 'endpoint_id'])
            );

            return $this->paginatedSuccess($deliveries, WebhookDeliveryResource::class, 'Deliveries retrieved.');
        } catch (Throwable $e) {
            Log::error('Failed to fetch deliveries: ' . $e->getMessage());
            return $this->error('Failed to fetch deliveries.', 500);
        }
    }

    public function show(Request $request, WebhookDelivery $delivery): JsonResponse
    {
        try {
            // Verify ownership
            $client = $request->user();
            $delivery->load('webhookEndpoint');

            if ($delivery->webhookEndpoint->client_id !== $client->id) {
                return $this->error('Unauthorized.', 403);
            }

            // Load all logs for this delivery
            $delivery->load(['webhookLogs' => function ($query) {
                $query->orderBy('attempt_number', 'asc');
            }]);

            return $this->success(new WebhookDeliveryResource($delivery), 'Delivery details retrieved.');
        } catch (Throwable $e) {
            Log::error('Failed to fetch delivery: ' . $e->getMessage());
            return $this->error('Failed to fetch delivery.', 500);
        }
    }

    public function retry(Request $request, WebhookDelivery $delivery): JsonResponse
    {
        try {
            $delivery->load('webhookEndpoint');

            $updatedDelivery = RetryWebhookDeliveryAction::run($request->user(), $delivery);

            return $this->success([
                'delivery_id' => $updatedDelivery->id,
                'status' => 'pending',
            ], 'Delivery retry queued.');
        } catch (AuthorizationException $e) {
            return $this->error('Unauthorized.', 403);
        } catch (ValidationException $e) {
            return $this->error($e->getMessage(), 400);
        } catch (Throwable $e) {
            Log::error('Failed to retry delivery: ' . $e->getMessage());
            return $this->error('Failed to retry delivery.', 500);
        }
    }

    public function logs(Request $request, WebhookDelivery $delivery): JsonResponse
    {
        try {
            // Verify ownership
            $client = $request->user();
            $delivery->load('webhookEndpoint');

            if ($delivery->webhookEndpoint->client_id !== $client->id) {
                return $this->error('Unauthorized.', 403);
            }

            // Get logs ordered by attempt number
            $logs = $delivery->webhookLogs()
                ->orderBy('attempt_number', 'asc')
                ->get();

            return $this->success([
                'delivery_id' => $delivery->id,
                'logs' => WebhookLogResource::collection($logs),
            ], 'Delivery logs retrieved.');
        } catch (Throwable $e) {
            Log::error('Failed to fetch delivery logs: ' . $e->getMessage());
            return $this->error('Failed to fetch delivery logs.', 500);
        }
    }
}
