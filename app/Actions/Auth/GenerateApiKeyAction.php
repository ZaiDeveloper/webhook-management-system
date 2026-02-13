<?php

namespace App\Actions\Auth;

use Lorisleiva\Actions\Concerns\AsAction;
use Illuminate\Support\Str;

/**
 * @method static array run()
 */
class GenerateApiKeyAction
{
    use AsAction;

    public function handle(): array
    {
        $key = 'wh_live_' . Str::random(32);
        $hash = hash('sha256', $key);

        return ['key' => $key, 'hash' => $hash];
    }
}
