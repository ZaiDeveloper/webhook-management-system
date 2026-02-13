<?php

namespace App\Http\Requests\Webhook;

use App\Enums\EventType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

use App\Rules\ReachableUrl;

class RegisterWebhookRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'url' => [
                'required',
                'url',
                'starts_with:https://',
                new ReachableUrl,
                Rule::unique('webhook_endpoints')->where(fn($query) => $query->where('client_id', $this->user()->id)->whereNull('deleted_at')),
            ],
            'events' => ['required', 'array', 'min:1'],
            'events.*' => ['required', 'string', Rule::in(EventType::values())],
            'description' => ['nullable', 'string', 'max:255'],
            'metadata' => ['nullable', 'array'],
        ];
    }
}
