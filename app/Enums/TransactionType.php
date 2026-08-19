<?php

namespace App\Enums;

enum TransactionType: string
{
    case CHARGE     = 'charge';     
    case REFUND     = 'refund';     
    case CHARGEBACK = 'chargeback'; 
    case PAYOUT     = 'payout';     
    case FEE        = 'fee';
    case HOLD       = 'hold';
    
    public function label(): string
    {
        return match ($this) {
            self::CHARGE        => 'Charge / Payment',
            self::REFUND        => 'Refund',
            self::CHARGEBACK    => 'Chargeback / Dispute',
            self::PAYOUT        => 'Payout / Withdrawal',
            self::FEE           => 'Fee',
            self::HOLD          => 'Hold',
        };
    }
}
