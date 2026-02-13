# Webhook Management System

## Overview

A robust, scalable webhook management system built with Laravel 12. It allows applications to register webhook endpoints, receive reliable event notifications, and monitor delivery status. The system features exponential backoff retry logic, HMAC signature verification for security, and comprehensive observability through detailed logs and analytics.

## Tech Stack

- **Framework**: Laravel 12.x (Used latest stable version to showcase modern standards)
- **Database**: MySQL 8.x
- **Queue/Cache**: Redis 7.x
- **HTTP Client**: Guzzle

## Architecture Decisions

### Retry Strategy

The system implements an exponential backoff strategy for failed webhook deliveries as specified in the requirements.

- **Attempts**: Maximum 6 attempts.
- **Delays**:
    - Attempt 1: Immediate
    - Attempt 2: 1 minute
    - Attempt 3: 5 minutes
    - Attempt 4: 30 minutes
    - Attempt 5: 2 hours
    - Attempt 6: 6 hours (Final)
- **Failure Handling**: After the final attempt, the delivery is marked as `failed` and the endpoint's `consecutive_failures` counter is incremented.

### Queue Processing

Webhooks are processed asynchronously using Laravel Queues with Redis.

- **Dedicated Queue**: A specific `webhooks` queue is used to isolate webhook traffic from other system jobs.
- **Job Class**: `SendWebhookJob` handles signing, delivery, and logging.
- **Isolation**: Failed webhooks do not block the processing of new events or other queues.

### Security

- **HMAC Signatures**: Every payload is signed with `HMAC-SHA256` using a unique per-endpoint secret. Clients verify this using the `X-Webhook-Signature` header.
- **API Key Authentication**: All API requests are authenticated via Bearer tokens. API keys are stored as SHA-256 hashes.
- **Endpoint Disabling**: If an endpoint fails 10 consecutive times, it is automatically disabled to prevent further resource waste.

### Performance Optimizations

- **Database Indexes**: Foreign keys and status columns are indexed.
- **Eager Loading**: Relations are eager-loaded to prevent N+1 issues.
- **Rate Limiting**: Enforced at the client level (60 req/min) to prevent abuse.

## Setup Instructions

### Prerequisites

- PHP 8.2+
- Composer
- MySQL
- Redis (Recommended for queues)

### Installation Steps

1. Clone repository
    ```bash
    git clone https://github.com/ZaiDeveloper/webhook-management-system.git
    cd webhook-management-system
    ```
2. Install dependencies
    ```bash
    composer install
    ```
3. Configure environment
    ```bash
    cp .env.example .env
    # Update DB_ and REDIS_ credentials in .env
    ```
4. Run migrations and seeders
    ```bash
    php artisan migrate --seed
    ```
5. Start queue worker
    ```bash
    php artisan queue:work --queue=webhooks,default
    ```
6. Start development server
    ```bash
    php artisan serve
    ```

## Artisan Commands

Custom commands implemented for system maintenance:

- **Retry All Failed**: `php artisan webhooks:retry-failed`
- **Retry Specific**: `php artisan webhooks:retry {delivery_id}`
- **Cleanup (30 days)**: `php artisan webhooks:cleanup`

## Environment Variables

Ensure your `.env` file has the following configurations:

```ini
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=webhook_management_system
DB_USERNAME=root
DB_PASSWORD=

QUEUE_CONNECTION=redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379
```

### Docker Setup (if provided)

If you prefer using Docker, a `docker-compose.yml` file is included.

1. **Build and Start Containers**:
    ```bash
    docker-compose up -d --build
    ```
2. **Install Dependencies**:
    ```bash
    docker-compose exec app composer install
    ```
3. **Run Migrations**:
    ```bash
    docker-compose exec app php artisan migrate --seed
    ```

## Running the Application

### Start Queue Worker

The queue worker is essential for processing webhooks asynchronously.

```bash
php artisan queue:work --queue=webhooks,default --tries=3 --timeout=90
```

### Start Development Server

```bash
php artisan serve
```

## API Documentation

### Authentication

To authenticate with the API, you must include your API Key in the `Authorization` header of every request.

**Getting an API Key:**

1. **Register** a new client via `POST /api/v1/auth/register` and copy the `api_key` from the response.
2. **Login** via `POST /api/v1/auth/login` to rotate/get a new key if you lost the old one.

**Using an API Key:**
Include the key as a Bearer token in your request headers.

**Header:**

```http
Authorization: Bearer wh_test_demo123456789abc
```

### Example: Register Webhook Endpoint

**Request:**

`POST /api/v1/webhooks`

```json
{
    "url": "https://webhook.site/e21c0e45-118e-4296-85d6-6fe32e1829cd",
    "events": ["order.created", "payment.succeeded"],
    "description": "Production endpoint",
    "metadata": {
        "env": "production",
        "team": "backend"
    }
}
```

**Response (201 Created):**

```json
{
    "status": "success",
    "message": "Webhook endpoint created.",
    "data": {
        "endpoint": {
            "id": "019c54b7-fec5-739e-b1c6-8977689dfdad",
            "url": "https://webhook.site/e21c0e45-118e-4296-85d6-6fe32e1829cd",
            "events": ["order.created", "payment.succeeded"],
            "description": "Production endpoint",
            "metadata": {
                "env": "production",
                "team": "backend"
            },
            "is_active": true,
            "consecutive_failures": null,
            "created_at": "2026-02-13T01:57:50.000000Z"
        },
        "secret": "wh_sec_Wahsng99yltA93pQvYap2cRk9712Iv4p",
        "note": "Please save this secret. It will not be shown again."
    }
}
```

> **Note**: The `secret` is only shown once upon creation. Store it securely to verify HMAC signatures.

### Example: Trigger Event

**Request:**

`POST /api/v1/events`

```json
{
    "id": "evt_1234567890",
    "event": "order.created",
    "timestamp": "2025-02-08T14:30:00Z",
    "data": {
        "order_id": "ord_abc123",
        "customer_id": "cus_xyz789",
        "amount": 99.99,
        "currency": "USD",
        "status": "pending"
    }
}
```

**Response (200 OK):**

```json
{
    "status": "success",
    "message": "Event triggered successfully.",
    "data": {
        "event": "order.created",
        "matched_endpoints": 1,
        "delivery_ids": ["019c54b9-5d91-706d-9bc2-5f465b584265"]
    }
}
```

> **Note**: The `delivery_ids` are the IDs of the deliveries that were sent to the endpoints. You can use these IDs to track the status of the deliveries.

### Verifying Webhook Signatures

To ensure the security of your webhooks, you should verify the signature of each request. The `X-Webhook-Signature` header contains the HMAC SHA-256 signature of the request body (signed using your endpoint's secret).

**PHP Example:**

```php
function verifyWebhookSignature(string $payload, string $signature, string $secret, string $timestamp): bool {
    $expectedSignature = hash_hmac('sha256', $timestamp . '.' . $payload, $secret);
    return hash_equals('sha256=' . $expectedSignature, $signature);
}
```

## Database Schema

### Entity Relationship Overview

- **clients**: Stores API consumers (Name, Email, API Key Hash).
- **webhook_endpoints**: Stores registered URLs (Events, Secret Hash, Failure Count). Belongs to a Client.
- **webhook_deliveries**: records each event instance attempted for an endpoint.
- **webhook_logs**: Detailed audit trail of every HTTP attempt (Headers, Body, Status Code, Duration).

### Indexes

Performance is optimized using the following indexes:

- `webhook_deliveries(webhook_endpoint_id, status)`: Optimization for fetching pending/failed deliveries.
- `webhook_logs(webhook_delivery_id)`: Fast retrieval of logs for a specific delivery.
- `clients(email)`: Unique index for authentication lookup.

## Testing

Run the full test suite (Feature & Unit tests):

```bash
php artisan test
```

## Queue Management

### Monitoring Queues

You can monitor the queue status or clear stuck jobs using standard Artisan commands:

```bash
# Check queue workload
php artisan queue:monitor webhooks

# Retry all failed jobs in the failed_jobs table
php artisan queue:retry all

# Flush all failed jobs
php artisan queue:flush
```

### Retry Failed Webhooks

We provide a custom command to specifically retry webhook deliveries that are in a `failed` state (status 3):

```bash
php artisan webhooks:retry-failed
```

## Demo Data

The seeder populates the database with the following test accounts:

### Demo Clients

1. **Demo Client Inc**
    - **Email**: `demo@example.com`
    - **Password**: `password`
    - **API Key**: `wh_test_demo123456789abc`

2. **Test Company Ltd**
    - **Email**: `test@example.com`
    - **Password**: `password`
    - **API Key**: `wh_test_test987654321xyz`

### Triggering Demo Events

You can use the provided [Postman Collection](Webhook_System_API.postman_collection.json) or the `/api/v1/events` endpoint to simulate traffic and watch the system process webhooks in real-time.

### Webhook Endpoints

- `GET /api/v1/webhooks` - List all endpoints
- `GET /api/v1/webhooks/{id}` - Details
- `PUT /api/v1/webhooks/{id}` - Update URL/Events
- `DELETE /api/v1/webhooks/{id}` - Soft delete
- `PATCH /api/v1/webhooks/{id}/enable` - Re-activate
- `PATCH /api/v1/webhooks/{id}/disable` - De-activate
- `POST /api/v1/webhooks/{id}/rotate-secret` - New HMAC secret
- `POST /api/v1/webhooks/{id}/test` - Trigger test payload

### Deliveries & Events

- `GET /api/v1/deliveries` - List deliveries (Filter: `status`, `endpoint_id`)
- `GET /api/v1/deliveries/{id}` - Delivery details
- `GET /api/v1/deliveries/{id}/logs` - View attempt history
- `POST /api/v1/deliveries/{id}/retry` - Manual retry
- `GET /api/v1/events` - List triggered events history
- `POST /api/v1/events` - Trigger custom event (Simulation)

### Analytics

- `GET /api/v1/analytics/overview` - Dashboard statistics
- `GET /api/v1/analytics/success-rate` - Success percentage metrics
- `GET /api/v1/analytics/failed-endpoints` - List of endpoints with high failure rates

## Rate Limiting

- **Limit**: 60 requests per minute per API Key.
- **Headers**:
    - `X-RateLimit-Limit`: 60
    - `X-RateLimit-Remaining`: Count left
    - `Retry-After`: Seconds to wait if 429 occurs

## Postman Collection

A full Postman collection with environment variables is available in `Webhook_System_API.postman_collection.json`.
