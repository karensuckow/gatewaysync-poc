<?php

namespace App\Enums;

enum GatewayType: string
{
    case STRIPE         = 'stripe';
    case PAYPAL         = 'paypal';

    public function label(): string
    {
        return match ($this) {
            self::STRIPE    => 'Stripe',
            self::PAYPAL    => 'PayPal',
        };
    }

    public function separator(): string
    {
        return match($this) {
            self::STRIPE, self::PAYPAL => ',',
        };
    }

    public function getCustomerEmailColumn(): string
    {
        return match($this) {
            self::STRIPE    => 'Customer Email',
            self::PAYPAL    => 'From Email Address',
        };
    }
}
