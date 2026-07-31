<?php

namespace App\Enums;

enum GatewayType: string
{
    case STRIPE = 'stripe';
    case PAYPAL = 'paypal';
    case MERCADO_PAGO = 'mercadopago';

    public function label(): string
    {
        return match ($this) {
            self::STRIPE => 'Stripe Payments',
            self::PAYPAL => 'PayPal',
            self::MERCADO_PAGO => 'Mercado Pago',
        };
    }
}
