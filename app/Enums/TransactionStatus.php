<?php

namespace App\Enums;

enum TransactionStatus: string 
{
    case COMPLETED = 'completed';
    case PENDING   = 'pending';
    case FAILED    = 'failed';
    case CANCELED  = 'canceled';
    case REVERSED  = 'reversed';
    case REFUNDED  = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::COMPLETED     => 'Completed',
            self::PENDING       => 'Pending',
            self::FAILED        => 'Failed',
            self::CANCELED      => 'Canceled',
            self::REVERSED      => 'Reversed',
            self::REFUNDED      => 'Refunded',
        };
    }
}