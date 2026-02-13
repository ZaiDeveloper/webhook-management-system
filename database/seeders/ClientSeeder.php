<?php

namespace Database\Seeders;

use App\Enums\WebhookStatus;
use App\Models\Client;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ClientSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Client 1: Demo Client Inc
        $client1 = Client::firstOrCreate(
            ['email' => 'demo@example.com'],
            [
                'name' => 'Demo Client Inc',
                'password' => 'password',
                'api_key_hash' => hash('sha256', 'wh_test_demo123456789abc'),
                'rate_limit' => 100,
                'is_active' => true,
            ]
        );

        // Client 2: Test Company Ltd
        $client2 = Client::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test Company Ltd',
                'password' => 'password',
                'api_key_hash' => hash('sha256', 'wh_test_test987654321xyz'),
                'rate_limit' => 100,
                'is_active' => true,
            ]
        );

        // Endpoint 1 for Client 1
        $endpoint1 = $client1->webhookEndpoints()->firstOrCreate(
            ['url' => 'https://webhook.site/unique-id-1'],
            [
                'events' => ['order.created', 'order.updated'],
                'description' => 'Order Events',
                'secret_hash' => hash('sha256', 'wh_sec_' . Str::random(32)),
                'is_active' => true,
            ]
        );

        // Endpoint 2 for Client 1
        $endpoint2 = $client1->webhookEndpoints()->firstOrCreate(
            ['url' => 'https://webhook.site/unique-id-2'],
            [
                'events' => ['payment.succeeded', 'payment.failed'],
                'description' => 'Payment Events',
                'secret_hash' => hash('sha256', 'wh_sec_' . Str::random(32)),
                'is_active' => true,
            ]
        );

        // Endpoint 1 for Client 2
        $endpoint3 = $client2->webhookEndpoints()->firstOrCreate(
            ['url' => 'https://webhook.site/unique-id-3'],
            [
                'events' => ['user.created'],
                'description' => 'User Events',
                'secret_hash' => hash('sha256', 'wh_sec_' . Str::random(32)),
                'is_active' => true,
            ]
        );

        // Seed Deliveries only if none exist for Endpoint 1 (Prevents duplicates on re-seed)
        if ($endpoint1->webhookDeliveries()->count() === 0) {
            // 50 Successful Deliveries
            for ($i = 0; $i < 50; $i++) {
                $date = Carbon::now()->subDays(rand(0, 7));
                $delivery = $endpoint1->webhookDeliveries()->create([
                    'event_type' => 'order.created',
                    'payload' => ['order_id' => 'ord_' . Str::random(8), 'amount' => rand(10, 500)],
                    'status' => WebhookStatus::DELIVERED,
                    'http_status_code' => 200,
                    'attempts' => 1,
                    'delivered_at' => $date,
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);

                // Log for success
                $delivery->webhookLogs()->create([
                    'attempt_number' => 1,
                    'http_status_code' => 200,
                    'request_headers' => ['Content-Type' => 'application/json'],
                    'request_body' => $delivery->payload,
                    'response_body' => '{"success": true}',
                    'duration_ms' => rand(50, 200),
                    'created_at' => $date,
                ]);
            }

            // 5 Pending Deliveries (Scheduled for retry)
            for ($i = 0; $i < 5; $i++) {
                $date = Carbon::now()->subMinutes(rand(10, 60));
                $delivery = $endpoint1->webhookDeliveries()->create([
                    'event_type' => 'order.updated',
                    'payload' => ['order_id' => 'ord_' . Str::random(8), 'status' => 'shipped'],
                    'status' => WebhookStatus::PENDING,
                    'http_status_code' => 500,
                    'attempts' => 2,
                    'next_retry_at' => Carbon::now()->addMinutes(5),
                    'last_attempt_at' => $date,
                    'error_message' => 'Timeout',
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);

                // Log for previous failed attempts
                $delivery->webhookLogs()->create([
                    'attempt_number' => 1,
                    'http_status_code' => 504,
                    'request_headers' => ['Content-Type' => 'application/json'],
                    'request_body' => $delivery->payload,
                    'response_body' => 'Gateway Timeout',
                    'duration_ms' => 10000,
                    'error_message' => 'Read timed out',
                    'created_at' => $date,
                ]);
            }
        }

        // Seed Deliveries only if none exist for Endpoint 2 (Prevents duplicates on re-seed)
        if ($endpoint2->webhookDeliveries()->count() === 0) {
            // 10 Failed Deliveries (after 6 attempts)
            for ($i = 0; $i < 10; $i++) {
                $date = Carbon::now()->subDays(rand(0, 3));
                $delivery = $endpoint2->webhookDeliveries()->create([
                    'event_type' => 'payment.failed',
                    'payload' => ['payment_id' => 'pay_' . Str::random(8), 'reason' => 'insufficient_funds'],
                    'status' => WebhookStatus::FAILED,
                    'http_status_code' => 500,
                    'attempts' => 6, // Max attempts reached
                    'next_retry_at' => null,
                    'error_message' => 'Client error: 500 Internal Server Error',
                    'created_at' => $date,
                    'updated_at' => $date,
                ]);

                // Create logs for failed attempts
                for ($attempt = 1; $attempt <= 6; $attempt++) {
                    $delivery->webhookLogs()->create([
                        'attempt_number' => $attempt,
                        'http_status_code' => 500,
                        'request_headers' => ['Content-Type' => 'application/json'],
                        'request_body' => $delivery->payload,
                        'response_body' => 'Internal Server Error',
                        'duration_ms' => rand(100, 500),
                        'error_message' => 'Request failed with status 500',
                        'created_at' => $date->copy()->addMinutes($attempt * 10),
                    ]);
                }
            }
        }
    }
}
