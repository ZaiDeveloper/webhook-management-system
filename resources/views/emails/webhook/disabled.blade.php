<x-mail::message>
    # Webhook Endpoint Disabled

    Hello,

    Your webhook endpoint **{{ $webhookEndpoint->url }}** has been automatically disabled after **10 consecutive delivery failures**.

    To re-enable this endpoint, please fix the underlying issue and update the endpoint status in your settings.

    <x-mail::button :url="config('app.url')">
        Manage Webhooks
    </x-mail::button>

    Thanks,<br>
    {{ config('app.name') }}
</x-mail::message>