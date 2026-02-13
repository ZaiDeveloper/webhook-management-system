<?php

namespace App\Actions\Auth;

use App\Models\Client;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static ?Client run(string $apiKey)
 */
class ValidateApiKeyAction
{
    use AsAction;

    public function handle(string $apiKey): ?Client
    {
        $hash = hash('sha256', $apiKey);

        return Client::where('api_key_hash', $hash)
            ->where('is_active', true)
            ->first();
    }
}
