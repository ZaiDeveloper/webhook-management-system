<?php

namespace App\Http\Middleware;

use App\Actions\Auth\ValidateApiKeyAction;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiKeyMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (! $token) {
            return response()->json(['message' => 'Unauthenticated. Bearer token missing.'], 401);
        }

        // Validate API key format
        if (! preg_match('/^wh_(live|test)_/', $token)) {
            return response()->json(['message' => 'Invalid API Key format. Must start with wh_live_ or wh_test_'], 401);
        }

        $client = ValidateApiKeyAction::run($token);

        if (! $client) {
            return response()->json(['message' => 'Invalid API Key.'], 401);
        }

        // Attach client to request for easy access in controllers
        $request->merge(['client' => $client]);
        $request->setUserResolver(fn() => $client); // Optional: treat client as user

        return $next($request);
    }
}
