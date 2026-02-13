<?php

namespace App\Http\Controllers\Api;

use App\Actions\Analytics\{GetAnalyticsOverviewAction, GetFailedEndpointsAction, GetSuccessRateAction};
use App\Http\Controllers\Controller;
use App\Traits\ApiResponse;
use Illuminate\Http\{JsonResponse, Request};
use Illuminate\Support\Facades\Log;
use Throwable;

class AnalyticsController extends Controller
{
    use ApiResponse;

    public function overview(Request $request): JsonResponse
    {
        try {
            $data = GetAnalyticsOverviewAction::run($request->user());
            return $this->success($data, 'Analytics overview retrieved.');
        } catch (Throwable $e) {
            Log::error('Analytics overview failed: ' . $e->getMessage());
            return $this->error('Failed to retrieve analytics overview.', 500);
        }
    }

    public function successRate(Request $request): JsonResponse
    {
        try {
            $period = $request->input('period', '7d');
            $data = GetSuccessRateAction::run($request->user(), $period);
            return $this->success($data, 'Success rate retrieved.');
        } catch (Throwable $e) {
            Log::error('Success rate failed: ' . $e->getMessage());
            return $this->error('Failed to retrieve success rate.', 500);
        }
    }

    public function failedEndpoints(Request $request): JsonResponse
    {
        try {
            $data = GetFailedEndpointsAction::run($request->user());
            return $this->success($data, 'Failed endpoints retrieved.');
        } catch (Throwable $e) {
            Log::error('Failed endpoints failed: ' . $e->getMessage());
            return $this->error('Failed to retrieve failed endpoints.', 500);
        }
    }
}
