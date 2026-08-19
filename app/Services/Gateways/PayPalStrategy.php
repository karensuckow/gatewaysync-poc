<?php

namespace App\Services\Gateways;

use Override;
use App\Enums\GatewayType;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Exceptions\UnmappedGatewayDataException;
use App\Services\Gateways\Contracts\GatewayStrategyInterface;

class PayPalStrategy extends AbstractGatewayStrategy implements GatewayStrategyInterface
{

    #[Override]
    public function getGatewayType(): GatewayType
    {
        return GatewayType::PAYPAL;
    }

    #[Override]
    public function getRequiredHeaders(): array
    {
        throw new \Exception('Not implemented');
    }

    #[Override]
    public function getRequiredColumns(): array
    {
        throw new \Exception('Not implemented');
    }

    #[Override]
    public function processChunk(array $rows, int $importBatchId): array
    {
        throw new \Exception('Not implemented');
    }

    #[Override]
    public function validateHeaders(array $headers): void
    {
        throw new \Exception('Not implemented');
    }

    #[Override]
    public function mapTransactionStatus(string $status): ?TransactionStatus
    {
        return match (strtolower($status)) {
            'completed'             => TransactionStatus::COMPLETED,
            'pending', 'placed'     => TransactionStatus::PENDING,
            'failed', 'denied'      => TransactionStatus::FAILED,
            'canceled', 'cancelled' => TransactionStatus::CANCELED,
            'reversed', 'refunded'  => TransactionStatus::REVERSED,
            default                 => throw new UnmappedGatewayDataException("Unknown Transaction Status {$status} on Paypal"),
        };
    }

    #[Override]
    public function mapTransactionType(string $type): ?TransactionType
    {
        $typeLower = strtolower($type);

        return match (true) {
            in_array($typeLower, [
                'website payment', 
                'express checkout payment', 
                'mobile payment', 
                'subscription payment',
                'payment'
            ]) => TransactionType::CHARGE,
            
            $typeLower === 'refund' => TransactionType::REFUND,
            
            in_array($typeLower, ['chargeback', 'reversal']) => TransactionType::CHARGEBACK,
            
            in_array($typeLower, ['general withdrawal', 'bank deposit to pp account']) => TransactionType::PAYOUT,
            
            $typeLower === 'fee reversal' => TransactionType::FEE,
            
            str_contains($typeLower, 'hold') => TransactionType::HOLD,
            
            default => throw new UnmappedGatewayDataException("Unknown Transaction Type {$type} on Paypal"),
        };
    }

}
