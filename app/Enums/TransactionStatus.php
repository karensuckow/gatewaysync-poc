<?php

namespace App\Enums;

enum TransactionStatus: string 
{
    case PENDING = 'pending';       // Registered, but not confirmed by the gateway
    case PAID = 'paid';             // Money received successfully
    case FAILED = 'failed';         // Transaction rejected (ex: no credit card limit, fraud)
    case REFUNDED = 'refunded';     // The merchant voluntarily refunded the money
    case CHARGEBACK = 'chargeback'; // Customer disputed the purchase in the credit card

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Pending',
            self::PAID => 'Paid',
            self::FAILED => 'Failed',
            self::REFUNDED => 'Refunded',
            self::CHARGEBACK => 'Chargeback',
        };
    }
}