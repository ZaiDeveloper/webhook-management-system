<?php

namespace App\Enums;

enum EventType: string
{
    case ORDER_CREATED = 'order.created';
    case ORDER_UPDATED = 'order.updated';
    case ORDER_CANCELLED = 'order.cancelled';
    case PAYMENT_SUCCEEDED = 'payment.succeeded';
    case PAYMENT_FAILED = 'payment.failed';
    case USER_CREATED = 'user.created';
    case USER_UPDATED = 'user.updated';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
