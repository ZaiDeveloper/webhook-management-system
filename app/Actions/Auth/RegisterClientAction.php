<?php

namespace App\Actions\Auth;

use App\Models\Client;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static array run(string $name, string $email)
 */
class RegisterClientAction
{
    use AsAction;

    public function handle(string $name, string $email, string $password): array
    {
        $apiKeyData = GenerateApiKeyAction::run();

        $client = Client::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'api_key_hash' => $apiKeyData['hash'],
            'rate_limit' => 100, // Default
            'is_active' => true,
        ]);

        return [
            'client' => $client,
            'api_key' => $apiKeyData['key'],
        ];
    }
}
