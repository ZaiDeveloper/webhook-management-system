<?php

namespace App\Http\Requests\Event;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Enums\EventType;

class TriggerEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'event' => ['required', 'string', Rule::in(EventType::values())],
            'data' => [
                'required',
                'array',
                function ($attribute, $value, $fail) {
                    $jsonSize = strlen(json_encode($value));
                    if ($jsonSize > 102400) { // 100KB in bytes
                        $fail("The {$attribute} payload size exceeds the maximum allowed size of 100KB.");
                    }
                },
            ],
        ];
    }
}
