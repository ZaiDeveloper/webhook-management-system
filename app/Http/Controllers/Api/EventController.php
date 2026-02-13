<?php

namespace App\Http\Controllers\Api;

use App\Actions\Event\{GetEventsAction, TriggerEventAction};
use App\Http\Controllers\Controller;
use App\Http\Requests\Event\TriggerEventRequest;
use App\Traits\ApiResponse;
use Illuminate\Http\{JsonResponse, Request};
use Illuminate\Support\Facades\Log;
use Throwable;

class EventController extends Controller
{
    use ApiResponse;

    public function store(TriggerEventRequest $request): JsonResponse
    {
        try {
            $result = TriggerEventAction::run(
                $request->user(),
                $request->event,
                $request->data
            );

            return $this->success($result, 'Event triggered successfully.');
        } catch (Throwable $e) {
            Log::error('Event trigger failed: ' . $e->getMessage());
            return $this->error('Failed to trigger event.', 500);
        }
    }

    public function index(Request $request): JsonResponse
    {
        try {
            $events = GetEventsAction::run($request->user());

            return $this->success($events, 'Events retrieved successfully.');
        } catch (Throwable $e) {
            Log::error('Failed to retrieve events: ' . $e->getMessage());
            return $this->error('Failed to retrieve events.', 500);
        }
    }
}
