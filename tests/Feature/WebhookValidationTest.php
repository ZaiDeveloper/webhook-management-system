<?php

namespace Tests\Feature;

use App\Models\{Client, WebhookEndpoint};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class WebhookValidationTest extends TestCase
{
    use RefreshDatabase;

    protected $client;
    protected $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = Client::create([
            'name' => 'Test Client',
            'email' => 'test@example.com',
            'password' => 'password',
            'api_key_hash' => hash('sha256', 'wh_test_key'),
            'rate_limit' => 100,
            'is_active' => true,
        ]);

        $this->token = 'wh_test_key';
    }

    public function test_validates_https_url()
    {
        $response = $this->withToken($this->token)->postJson('/api/v1/webhooks', [
            'url' => 'http://insecure-url.com',
            'events' => ['order.created'],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['url']);
    }

    public function test_validates_allowed_events()
    {
        $response = $this->withToken($this->token)->postJson('/api/v1/webhooks', [
            'url' => 'https://valid-url.com',
            'events' => ['invalid.event'],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['events.0']);
    }

    public function test_validates_reachable_url()
    {
        Http::fake([
            'https://unreachable.com' => Http::response(null, 404),
            'https://reachable.com' => Http::response(null, 200),
        ]);

        // Test Unreachable
        $response = $this->withToken($this->token)->postJson('/api/v1/webhooks', [
            'url' => 'https://unreachable.com',
            'events' => ['order.created'],
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['url']);

        // Test Reachable
        $response2 = $this->withToken($this->token)->postJson('/api/v1/webhooks', [
            'url' => 'https://reachable.com',
            'events' => ['order.created'],
        ]);

        $response2->assertStatus(201);
    }

    public function test_secret_is_hashed_in_database()
    {
        Http::fake(['*' => Http::response(null, 200)]);

        $response = $this->withToken($this->token)->postJson('/api/v1/webhooks', [
            'url' => 'https://example.com/webhook',
            'events' => ['order.created'],
        ]);

        $response->assertStatus(201);

        $plainSecret = $response->json('data.secret');
        $endpointId = $response->json('data.endpoint.id');

        $this->assertNotEmpty($plainSecret);
        $this->assertStringStartsWith('wh_sec_', $plainSecret);

        $endpoint = WebhookEndpoint::find($endpointId);

        $this->assertNotEquals($plainSecret, $endpoint->secret_hash);
        $this->assertTrue(Hash::check($plainSecret, $endpoint->secret_hash));
    }

    public function test_prevents_duplicate_url_registration()
    {
        Http::fake(['*' => Http::response(null, 200)]);

        $url = 'https://example.com/duplicate';

        // First registration - Success
        $response1 = $this->withToken($this->token)->postJson('/api/v1/webhooks', [
            'url' => $url,
            'events' => ['order.created'],
        ]);

        $response1->assertStatus(201);

        // Second registration - Fail
        $response2 = $this->withToken($this->token)->postJson('/api/v1/webhooks', [
            'url' => $url,
            'events' => ['payment.succeeded'],
        ]);

        $response2->assertStatus(422)
            ->assertJsonValidationErrors(['url']);
    }

    public function test_prevents_duplicate_url_update()
    {
        Http::fake(['*' => Http::response(null, 200)]);

        // 1. Create Endpoint A
        $response1 = $this->withToken($this->token)->postJson('/api/v1/webhooks', [
            'url' => 'https://example.com/a',
            'events' => ['order.created'],
        ]);
        $idA = $response1->json('data.endpoint.id');

        // 2. Create Endpoint B
        $response2 = $this->withToken($this->token)->postJson('/api/v1/webhooks', [
            'url' => 'https://example.com/b',
            'events' => ['order.created'],
        ]);
        $idB = $response2->json('data.endpoint.id');

        // 3. Try to update B to have A's URL -> Fail
        $response3 = $this->withToken($this->token)->putJson("/api/v1/webhooks/{$idB}", [
            'url' => 'https://example.com/a',
        ]);

        $response3->assertStatus(422)
            ->assertJsonValidationErrors(['url']);
    }

    public function test_allows_update_same_url()
    {
        Http::fake(['*' => Http::response(null, 200)]);

        // 1. Create Endpoint A
        $response1 = $this->withToken($this->token)->postJson('/api/v1/webhooks', [
            'url' => 'https://example.com/a',
            'events' => ['order.created'],
        ]);
        $idA = $response1->json('data.endpoint.id');

        // 2. Update A with same URL -> Success
        $response2 = $this->withToken($this->token)->putJson("/api/v1/webhooks/{$idA}", [
            'url' => 'https://example.com/a',
            'description' => 'Updated Description',
        ]);

        $response2->assertStatus(200);
    }

    public function test_allows_registering_url_after_soft_delete()
    {
        Http::fake(['*' => Http::response(null, 200)]);

        $url = 'https://example.com/soft-delete-test';

        // 1. Register URL
        $response1 = $this->withToken($this->token)->postJson('/api/v1/webhooks', [
            'url' => $url,
            'events' => ['order.created'],
        ]);
        $response1->assertStatus(201);
        $id = $response1->json('data.endpoint.id');

        // 2. Delete URL (Soft Delete)
        $this->withToken($this->token)->deleteJson("/api/v1/webhooks/{$id}")->assertStatus(200);

        // 3. Register same URL again -> Should Success
        $response3 = $this->withToken($this->token)->postJson('/api/v1/webhooks', [
            'url' => $url,
            'events' => ['payment.succeeded'],
        ]);

        $response3->assertStatus(201);
    }
}
