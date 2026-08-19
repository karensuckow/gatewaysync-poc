<?php

namespace App\Services\Gateways\Contracts;

use App\Enums\GatewayType;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;

interface GatewayStrategyInterface
{
    public function getGatewayType(): GatewayType;
    public function processChunk(array $rows, int $importBatchId): array; 
    public function mapTransactionType(string $type): ?TransactionType;
    public function mapTransactionStatus(string $status): ?TransactionStatus;
    public function validateHeaders(array $headers): void;
    public function preload(array $chunk): void;
}
