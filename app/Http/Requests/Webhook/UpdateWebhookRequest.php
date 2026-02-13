<?php

namespace App\Http\Requests\Webhook;

use App\Enums\EventType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use App\Rules\ReachableUrl;

class UpdateWebhookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'url' => [
                'sometimes',
                'url',
                'starts_with:https://',
                new ReachableUrl,
                Rule::unique('webhook_endpoints')->ignore($this->route('webhook'))->where(fn($query) => $query->where('client_id', $this->user()->id)->whereNull('deleted_at')),
            ],
            'events' => ['sometimes', 'array', 'min:1'],
            'events.*' => ['required', 'string', Rule::in(EventType::values())],
            'description' => ['nullable', 'string', 'max:255'],
            'metadata' => ['nullable', 'array'],
            'is_active' => ['boolean'],
        ];
    }
}
