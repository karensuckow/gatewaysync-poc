<?php

namespace App\Services\Gateways;

use App\Enums\GatewayType;
use App\Services\Gateways\Contracts\GatewayStrategyInterface;

class GatewayFactory
{
    public function make(GatewayType $gateway): GatewayStrategyInterface
    {
        return match($gateway) {
            GatewayType::STRIPE => app(StripeStrategy::class),
            GatewayType::PAYPAL => app(PayPalStrategy::class),
        };
    }
}
