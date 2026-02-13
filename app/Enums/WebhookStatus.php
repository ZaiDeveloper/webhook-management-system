<?php

namespace App\Enums;

enum WebhookStatus: string
{
    case PENDING = 'pending';
    case DELIVERED = 'delivered';
    case FAILED = 'failed';
}
