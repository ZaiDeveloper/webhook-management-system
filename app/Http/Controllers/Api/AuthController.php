<?php

namespace App\Http\Controllers\Api;

use App\Actions\Auth\{RegisterClientAction, RotateClientKeyAction};
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\{LoginClientRequest, RegisterClientRequest};
use App\Http\Resources\ClientResource;
use App\Models\Client;
use App\Traits\ApiResponse;
use Illuminate\Http\{JsonResponse, Request};
use Illuminate\Support\Facades\{Hash, Log};
use Throwable;

class AuthController extends Controller
{
    use ApiResponse;

    public function register(RegisterClientRequest $request): JsonResponse
    {
        try {
            $result = RegisterClientAction::run(
                $request->name,
                $request->email,
                $request->password
            );

            return $this->success([
                'client' => new ClientResource($result['client']),
                'api_key' => $result['api_key'],
                'note' => 'Please save your API Key securely. It will not be shown again.'
            ], 'Client registered.', 201);
        } catch (Throwable $e) {
            Log::error('Client registration failed: ' . $e->getMessage());
            return $this->error('Failed to register client.', 500);
        }
    }

    public function login(LoginClientRequest $request): JsonResponse
    {
        try {
            $client = Client::where('email', $request->email)->first();

            if (! $client || ! Hash::check($request->password, $client->password)) {
                return $this->error('Invalid credentials.', 401);
            }

            // Rotate the API key on login to provide a fresh usable key,
            // as existing keys are stored as hashes and cannot be retrieved.

            $newKey = RotateClientKeyAction::run($client);

            return $this->success([
                'client' => new ClientResource($client),
                'api_key' => $newKey,
                'note' => 'A new API Key has been generated for this session.'
            ], 'Login successful.');
        } catch (Throwable $e) {
            Log::error('Login failed: ' . $e->getMessage());
            return $this->error('Login failed.', 500);
        }
    }

    public function refreshKey(Request $request): JsonResponse
    {
        try {
            $newKey = RotateClientKeyAction::run($request->user());

            return $this->success([
                'api_key' => $newKey,
            ], 'API key rotated.');
        } catch (Throwable $e) {
            Log::error('API Key rotation failed: ' . $e->getMessage());
            return $this->error('Failed to rotate API Key.', 500);
        }
    }
}
