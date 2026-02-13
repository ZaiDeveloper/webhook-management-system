<?php

namespace App\Actions\Auth;

use App\Models\Client;
use Lorisleiva\Actions\Concerns\AsAction;

/**
 * @method static string run(Client $client)
 */
class RotateClientKeyAction
{
    use AsAction;

    public function handle(Client $client): string
    {
        $apiKeyData = GenerateApiKeyAction::run();

        $client->update([
            'api_key_hash' => $apiKeyData['hash'],
        ]);

        return $apiKeyData['key'];
    }
}
