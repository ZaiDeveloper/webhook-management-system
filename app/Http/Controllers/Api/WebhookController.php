<?php

namespace App\Http\Controllers\Api;

use App\Actions\Webhook\{CreateWebhookEndpointAction, DeleteWebhookEndpointAction, DisableWebhookEndpointAction, EnableWebhookEndpointAction, RotateWebhookSecretAction, TestWebhookEndpointAction, UpdateWebhookEndpointAction};
use App\Http\Controllers\Controller;
use App\Http\Requests\Webhook\{RegisterWebhookRequest, UpdateWebhookRequest};
use App\Http\Resources\WebhookEndpointResource;
use App\Traits\ApiResponse;
use Illuminate\Http\{JsonResponse, Request};
use Illuminate\Support\Facades\Log;
use Throwable;

class WebhookController extends Controller
{
    use ApiResponse;

    public function index(Request $request): JsonResponse
    {
        try {
            $endpoints = $request->user()->webhookEndpoints()->paginate(10);

            return $this->paginatedSuccess($endpoints, WebhookEndpointResource::class, 'Webhooks retrieved.');
        } catch (Throwable $e) {
            Log::error('Failed to list webhooks: ' . $e->getMessage());
            return $this->error('Failed to retrieve webhooks.', 500);
        }
    }

    public function store(RegisterWebhookRequest $request): JsonResponse
    {
        try {
            $result = CreateWebhookEndpointAction::run($request->user(), $request->validated());

            return $this->success([
                'endpoint' => new WebhookEndpointResource($result['endpoint']),
                'secret' => $result['secret'],
                'note' => 'Please save this secret. It will not be shown again.'
            ], 'Webhook endpoint created.', 201);
        } catch (Throwable $e) {
            Log::error('Webhook creation failed: ' . $e->getMessage());
            return $this->error('Failed to register webhook endpoint.', 500);
        }
    }

    public function show(Request $request, string $id): JsonResponse
    {
        try {
            $endpoint = $request->user()->webhookEndpoints()->findOrFail($id);

            return $this->success(new WebhookEndpointResource($endpoint), 'Webhook endpoint retrieved.');
        } catch (Throwable $e) {
            return $this->error('Webhook endpoint not found.', 404);
        }
    }

    public function update(UpdateWebhookRequest $request, string $id): JsonResponse
    {
        try {
            $endpoint = $request->user()->webhookEndpoints()->findOrFail($id);

            $updatedEndpoint = UpdateWebhookEndpointAction::run($endpoint, $request->validated());

            return $this->success(new WebhookEndpointResource($updatedEndpoint), 'Webhook endpoint updated.');
        } catch (Throwable $e) {
            Log::error('Webhook update failed: ' . $e->getMessage());
            return $this->error('Failed to update webhook endpoint.', 500);
        }
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        try {
            $endpoint = $request->user()->webhookEndpoints()->findOrFail($id);

            DeleteWebhookEndpointAction::run($endpoint);

            return $this->success(null, 'Webhook endpoint deleted.');
        } catch (Throwable $e) {
            return $this->error('Webhook endpoint not found or cannot be deleted.', 404);
        }
    }

    public function rotateSecret(Request $request, string $id): JsonResponse
    {
        try {
            $endpoint = $request->user()->webhookEndpoints()->findOrFail($id);

            $secret = RotateWebhookSecretAction::run($endpoint);

            return $this->success([
                'secret' => $secret,
                'note' => 'Please save this new secret. The old one is invalid.'
            ], 'Webhook secret rotated.');
        } catch (Throwable $e) {
            Log::error('Secret rotation failed: ' . $e->getMessage());
            return $this->error('Failed to rotate secret.', 500);
        }
    }

    public function enable(Request $request, string $id): JsonResponse
    {
        try {
            $endpoint = $request->user()->webhookEndpoints()->findOrFail($id);

            $endpoint = EnableWebhookEndpointAction::run($endpoint);

            return $this->success(
                new WebhookEndpointResource($endpoint),
                'Webhook endpoint enabled.'
            );
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->error('Webhook endpoint not found.', 404);
        } catch (Throwable $e) {
            Log::error('Enable endpoint failed: ' . $e->getMessage(), ['webhook_id' => $id]);
            return $this->error('Failed to enable endpoint.', 500);
        }
    }

    public function disable(Request $request, string $id): JsonResponse
    {
        try {
            $endpoint = $request->user()->webhookEndpoints()->findOrFail($id);

            $endpoint = DisableWebhookEndpointAction::run($endpoint);

            return $this->success(
                new WebhookEndpointResource($endpoint),
                'Webhook endpoint disabled.'
            );
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->error('Webhook endpoint not found.', 404);
        } catch (Throwable $e) {
            Log::error('Disable endpoint failed: ' . $e->getMessage(), ['webhook_id' => $id]);
            return $this->error('Failed to disable endpoint.', 500);
        }
    }

    public function test(Request $request, string $id): JsonResponse
    {
        try {
            $endpoint = $request->user()->webhookEndpoints()->findOrFail($id);

            $delivery = TestWebhookEndpointAction::run($endpoint);

            return $this->success([
                'delivery_id' => $delivery->id,
                'status' => $delivery->status,
                'message' => 'Test webhook dispatched. Check delivery logs for results.'
            ], 'Test webhook sent.', 201);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return $this->error('Webhook endpoint not found.', 404);
        } catch (Throwable $e) {
            Log::error('Test webhook failed: ' . $e->getMessage(), ['webhook_id' => $id]);
            return $this->error('Failed to send test webhook.', 500);
        }
    }
}
