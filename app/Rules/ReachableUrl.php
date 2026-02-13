<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ReachableUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        try {
            $response = Http::timeout(3)->head($value);

            if (! $response->successful()) {
                $fail("The :attribute could not be reached (HTTP {$response->status()}).");
            }
        } catch (\Throwable $e) {
            // Log for debugging but fail gracefully
            // Log::warning("ReachableUrl validation failed for {$value}: " . $e->getMessage());
            $fail("The :attribute is not reachable or timed out.");
        }
    }
}
