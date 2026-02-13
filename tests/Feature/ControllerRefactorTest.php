<?php

namespace Tests\Feature;

use App\Models\Client;
use App\Models\WebhookDelivery;
use App\Models\WebhookEndpoint;
use App\Enums\WebhookStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
use App\Jobs\SendWebhookJob;

class ControllerRefactorTest extends TestCase
{
    use RefreshDatabase;

    protected $client;
    protected $endpoint;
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

        $this->endpoint = $this->client->webhookEndpoints()->create([
            'url' => 'https://test.com/webhook',
            'events' => ['order.created'],
            'secret_hash' => 'hashed_secret',
            'is_active' => true,
        ]);
    }

    public function test_delivery_retry_uses_action()
    {
        Queue::fake();

        $delivery = $this->endpoint->webhookDeliveries()->create([
            'event_type' => 'order.created',
            'payload' => ['foo' => 'bar'],
            'status' => WebhookStatus::FAILED,
            'attempts' => 3,
        ]);

        $response = $this->withToken($this->token)
            ->postJson("/api/v1/deliveries/{$delivery->id}/retry");

        $response->assertStatus(200);

        $delivery->refresh();
        $this->assertEquals(WebhookStatus::PENDING, $delivery->status);
        $this->assertEquals(0, $delivery->attempts);

        Queue::assertPushedOn('webhooks', SendWebhookJob::class);
    }

    public function test_analytics_overview_uses_action()
    {
        $this->endpoint->webhookDeliveries()->create([
            'event_type' => 'order.created',
            'payload' => [],
            'status' => WebhookStatus::DELIVERED,
        ]);

        $response = $this->withToken($this->token)->getJson('/api/v1/analytics/overview');

        $response->assertStatus(200)
            ->assertJsonPath('data.last_24h.total_deliveries', 1)
            ->assertJsonPath('data.last_24h.delivered', 1);
    }

    public function test_delivery_index_uses_action_with_filters()
    {
        $d1 = $this->endpoint->webhookDeliveries()->create([
            'event_type' => 'order.created',
            'payload' => [],
            'status' => WebhookStatus::DELIVERED,
            'created_at' => now()->subHour(),
        ]);

        $d2 = $this->endpoint->webhookDeliveries()->create([
            'event_type' => 'order.created',
            'payload' => [],
            'status' => WebhookStatus::FAILED,
            'created_at' => now(),
        ]);

        // Test all
        $response = $this->withToken($this->token)->getJson('/api/v1/deliveries');
        $response->assertStatus(200)
            ->assertJsonCount(2, 'data'); // 2 items

        // Test filter status=failed
        $responseFailed = $this->withToken($this->token)->getJson('/api/v1/deliveries?status=failed');
        $responseFailed->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $d2->id);
    }
}
