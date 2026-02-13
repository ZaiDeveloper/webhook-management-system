<?php

namespace Tests\Feature;

use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_register_client()
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(201)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'client' => ['id', 'name', 'email'],
                    'api_key',
                    'note',
                ],
            ]);

        $this->assertDatabaseHas('clients', [
            'email' => 'john@example.com',
        ]);
    }

    public function test_can_login_client()
    {
        $client = Client::create([
            'name' => 'Jane Doe',
            'email' => 'jane@example.com',
            'password' => 'password123', // Implicitly hashed via cast? No, casts handle retrieval/saving but create() might need manual hash or mutator if not handled. Wait, 'hashed' cast in Laravel handles setting too.
            'api_key_hash' => hash('sha256', 'old-key'),
            'rate_limit' => 60,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => 'jane@example.com',
            'password' => 'password123',
        ]);

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'client',
                    'api_key',
                ],
            ]);
    }

    public function test_can_refresh_key()
    {
        // We need a known key first. 
        // Let's register to get a key.
        $registerResponse = $this->postJson('/api/v1/auth/register', [
            'name' => 'Refresh User',
            'email' => 'refresh@example.com',
            'password' => 'password123',
        ]);

        $apiKey = $registerResponse->json('data.api_key');

        $response = $this->withToken($apiKey)->postJson('/api/v1/auth/refresh-key');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'api_key',
                ],
            ]);

        $newKey = $response->json('data.api_key');
        $this->assertNotEquals($apiKey, $newKey);
    }
}
