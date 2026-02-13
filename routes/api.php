<?php

use App\Http\Controllers\Api\{AnalyticsController, AuthController, DeliveryController, EventController, WebhookController};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Auth Routes
    Route::group([
        'prefix' => 'auth',
        'as' => 'auth.'
    ], function () {
        Route::post('/register', [AuthController::class, 'register'])->name('register');
        Route::post('/login', [AuthController::class, 'login'])->name('login');

        Route::middleware('auth.apikey')->group(function () {
            Route::post('/refresh-key', [AuthController::class, 'refreshKey'])->name('refresh_key');
        });
    });

    // Protected Routes (API Key Required)
    Route::middleware(['auth.apikey', 'ratelimit'])->group(function () {

        // Webhook Management
        Route::group([
            'prefix' => 'webhooks',
            'as' => 'webhooks.'
        ], function () {
            Route::get('/', [WebhookController::class, 'index'])->name('index');
            Route::post('/', [WebhookController::class, 'store'])->name('store');
            Route::get('/{webhook}', [WebhookController::class, 'show'])->name('show');
            Route::put('/{webhook}', [WebhookController::class, 'update'])->name('update');
            Route::delete('/{webhook}', [WebhookController::class, 'destroy'])->name('destroy');
            Route::patch('/{webhook}/enable', [WebhookController::class, 'enable'])->name('enable');
            Route::patch('/{webhook}/disable', [WebhookController::class, 'disable'])->name('disable');
            Route::post('/{webhook}/rotate-secret', [WebhookController::class, 'rotateSecret'])->name('rotate_secret');
            Route::post('/{webhook}/test', [WebhookController::class, 'test'])->name('test');
        });

        // Event Simulation
        Route::group([
            'prefix' => 'events',
            'as' => 'events.'
        ], function () {
            Route::get('/', [EventController::class, 'index'])->name('index');
            Route::post('/', [EventController::class, 'store'])->name('store');
        });

        // Deliveries
        Route::group([
            'prefix' => 'deliveries',
            'as' => 'deliveries.'
        ], function () {
            Route::get('/', [DeliveryController::class, 'index'])->name('index');
            Route::get('/{delivery}', [DeliveryController::class, 'show'])->name('show');
            Route::post('/{delivery}/retry', [DeliveryController::class, 'retry'])->name('retry');
            Route::get('/{delivery}/logs', [DeliveryController::class, 'logs'])->name('logs');
        });


        // Analytics
        Route::group([
            'prefix' => 'analytics',
            'as' => 'analytics.'
        ], function () {
            Route::get('/overview', [AnalyticsController::class, 'overview'])->name('overview');
            Route::get('/success-rate', [AnalyticsController::class, 'successRate'])->name('success_rate');
            Route::get('/failed-endpoints', [AnalyticsController::class, 'failedEndpoints'])->name('failed_endpoints');
        });

        // User Info
        Route::get('/user', function (Request $request) {
            return $request->user();
        })->name('user.me');
    });
});
