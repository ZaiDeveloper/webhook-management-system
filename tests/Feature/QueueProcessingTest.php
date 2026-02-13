<?php

namespace Tests\Feature;

use App\Actions\Event\TriggerEventAction;
use App\Jobs\SendWebhookJob;
use App\Models\Client;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Mail;
use App\Enums\WebhookStatus;
use App\Mail\WebhookEndpointDisabledMail;
use Tests\TestCase;

class QueueProcessingTest extends TestCase
{
    use RefreshDatabase;

    protected $client;
    protected $endpoint;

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

        $this->endpoint = $this->client->webhookEndpoints()->create([
            'url' => 'https://test.com/webhook',
            'events' => ['order.created'],
            'secret_hash' => 'hashed_secret',
            'is_active' => true,
        ]);
    }

    public function test_trigger_event_dispatches_job_to_webhooks_queue()
    {
        Queue::fake();

        TriggerEventAction::run($this->client, 'order.created', ['order_id' => 123]);

        Queue::assertPushedOn('webhooks', SendWebhookJob::class);

        Queue::assertPushed(SendWebhookJob::class, function ($job) {
            return $job->webhookDeliveryId !== null && $job->attempt === 0;
        });
    }

    public function test_job_processes_successfully()
    {
        Http::fake([
            'https://test.com/webhook' => Http::response('OK', 200),
        ]);

        $delivery = $this->endpoint->webhookDeliveries()->create([
            'event_type' => 'order.created',
            'payload' => ['foo' => 'bar'],
            'status' => WebhookStatus::PENDING,
        ]);

        $job = new SendWebhookJob($delivery->id, 0);
        $job->handle();

        $delivery->refresh();
        $this->assertEquals(WebhookStatus::DELIVERED, $delivery->status);
        $this->assertEquals(200, $delivery->http_status_code);
        $this->assertDatabaseHas('webhook_logs', [
            'webhook_delivery_id' => $delivery->id,
            'http_status_code' => 200,
        ]);
    }

    public function test_job_calculates_backoff_correctly()
    {
        $delivery = $this->endpoint->webhookDeliveries()->create([
            'event_type' => 'order.created',
            'payload' => ['foo' => 'bar'],
            'status' => WebhookStatus::PENDING,
        ]);

        $job = new SendWebhookJob($delivery->id, 0);

        $this->assertEquals(0, $job->calculateBackoff(1));
        $this->assertEquals(60, $job->calculateBackoff(2));
        $this->assertEquals(300, $job->calculateBackoff(3));
        $this->assertEquals(1800, $job->calculateBackoff(4));
        $this->assertEquals(7200, $job->calculateBackoff(5));
        $this->assertEquals(21600, $job->calculateBackoff(6));
        $this->assertEquals(21600, $job->calculateBackoff(10)); // Cap check
    }
    public function test_job_sends_correct_headers_and_signature()
    {
        Http::fake([
            'https://test.com/webhook' => Http::response('OK', 200),
        ]);

        $payload = ['order_id' => 123];
        $delivery = $this->endpoint->webhookDeliveries()->create([
            'event_type' => 'order.created',
            'payload' => $payload,
            'status' => WebhookStatus::PENDING,
        ]);

        $job = new SendWebhookJob($delivery->id, 0);
        $job->handle();

        Http::assertSent(function ($request) use ($delivery, $payload) {
            $hasCorrectUrl = $request->url() === 'https://test.com/webhook';
            $hasUserAgent = $request->hasHeader('User-Agent', 'WebhookSystem/1.0');
            $hasContentType = $request->hasHeader('Content-Type', 'application/json');
            $hasId = $request->hasHeader('X-Webhook-ID', $delivery->id);
            $hasTimestamp = $request->hasHeader('X-Webhook-Timestamp');

            // Verify Signature
            $timestamp = $request->header('X-Webhook-Timestamp')[0];
            $expectedSignature = 'sha256=' . hash_hmac('sha256', $timestamp . '.' . json_encode($payload), 'hashed_secret');
            $hasCorrectSignature = $request->header('X-Webhook-Signature')[0] === $expectedSignature;

            return $hasCorrectUrl && $hasUserAgent && $hasContentType && $hasId && $hasTimestamp && $hasCorrectSignature;
        });
    }

    public function test_endpoint_is_disabled_and_email_sent_after_10_failures()
    {
        Mail::fake();

        $delivery = $this->endpoint->webhookDeliveries()->create([
            'event_type' => 'order.created',
            'payload' => ['foo' => 'bar'],
            'status' => WebhookStatus::PENDING,
        ]);

        // Simulate 9 failures
        $this->endpoint->update(['consecutive_failures' => 9]);

        $job = new SendWebhookJob($delivery->id, 0);

        // Trigger failure manually
        $job->failed(new \Exception('Failed'));

        $this->endpoint->refresh();
        $this->assertFalse($this->endpoint->is_active);
        $this->assertEquals(10, $this->endpoint->consecutive_failures);

        Mail::assertSent(WebhookEndpointDisabledMail::class, function ($mail) {
            return $mail->webhookEndpoint->id === $this->endpoint->id;
        });
    }
}
