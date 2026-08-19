<?php

namespace App\Enums;

enum ImportBatchStatus: string
{
    case PENDING            = 'pending';
    case PROCESSING         = 'processing';
    case PREPARING          = 'preparing';
    case COMPLETED          = 'completed';
    case FAILED             = 'failed';
    case COMPLETED_ERROR    = 'completed_error';
    case CANCELLED          = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PENDING           => 'Pending',
            self::PROCESSING        => 'Processing',
            self::PREPARING         => 'Preparing',
            self::COMPLETED         => 'Completed',
            self::FAILED            => 'Failed',
            self::COMPLETED_ERROR   => 'Completed with errors',
            self::CANCELLED         => 'Cancelled',
        };
    }
}