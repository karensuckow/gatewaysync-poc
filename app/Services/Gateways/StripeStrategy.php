<?php

namespace App\Services\Gateways;

use Exception;
use Override;
use Throwable;
use App\Enums\GatewayType;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use App\Exceptions\UnmappedGatewayDataException;
use App\Models\FailedImportRow;
use App\Models\Transaction;
use App\Services\Gateways\Contracts\GatewayStrategyInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

class StripeStrategy extends AbstractGatewayStrategy implements GatewayStrategyInterface
{

    public function getGatewayType(): GatewayType
    {
        return GatewayType::STRIPE;
    }

    #[Override]
    public function getRequiredHeaders(): array
    {
        return [
            'id',
            'Customer Email',
            'Amount',
            'Fee',
            'Net',
            'Currency',
            'Type',
            'Status',
            'Created (UTC)',
            'Customer ID',
            'Description',
            'Card Brand'
        ];       
    }

    #[Override]
    public function getRequiredColumns(): array
    {
        return ['id', 'Customer Email'];
    }

    public function processChunk(array $rows, int $batchId): array
    {
        $transactions = [];
        $failedRows = [];
        $successCount = 0;
        $failCount = 0;

        Log::debug("entrou no process chunk");
        foreach ($rows as $row) {
            try {
                $this->validateRow($row);
                
                $transactions[] = $this->mapTransaction($row, $batchId);
                $successCount++;

            } catch (Throwable $e) {
                Log::debug("gerou exception: {$e->getMessage()}");
                // Build the error array for bulk insert later
                $failedRows[] = [
                    'import_batch_id' => $batchId,
                    'gateway'         => GatewayType::STRIPE->value,
                    'raw_data'        => json_encode($row), //array to json to insert into db
                    'error_message'   => $e->getMessage(),
                    'created_at'      => now(),
                    'updated_at'      => now(),
                ];
                $failCount++;
            }
        }

        // Massive upsert -> one query/chunk
        if (!empty($transactions)) {
            Log::debug("transactions não ta vazio, vai salvar");
            Transaction::upsert(
                $transactions,
                ['gateway', 'gateway_transaction_id'], // Unique keys
                [
                    'customer_id', 'amount', 'fee', 'net_amount', 'status', 
                    'payment_date', 'type', 'description', 'payment_method', 
                    'metadata', 'gateway_message', 'updated_at'
                ] // update if exists
            );
        }

        // massive error insert
        if (!empty($failedRows)) {
            FailedImportRow::insert($failedRows);
        }

        return ['success' => $successCount, 'fail' => $failCount];
    }

    private function mapTransaction(array $row, int $batchId): array
    {
        $customerId = $this->getCustomerId($row);
        Log::debug("recebeu o customer id {$customerId}");

        if (!$customerId) {
            throw new Exception('Customer ID could not be resolved (Missing email or preload failure).');
        }

        $metadata = [];
        foreach ($row as $key => $value) {
            if (!in_array($key, $this->getRequiredHeaders())) {
                $metadata[$key] = $value;
            }
        }

        return [
            'import_batch_id'        => $batchId,
            'customer_id'            => $customerId,
            'gateway'                => GatewayType::STRIPE->value,
            'gateway_transaction_id' => $row['id'] ?? null,
            'amount'                 => $this->convertToCents($row['Amount'] ?? null),
            'fee'                    => $this->convertToCents($row['Fee'] ?? null),
            'net_amount'             => $this->convertToCents($row['Net'] ?? null),
            'currency'               => strtolower($row['Currency'] ?? ''),
            //enums values to use on upsert
            'status'                 => $this->mapTransactionStatus($row['Status'] ?? '')->value,
            'payment_date'           => isset($row['Created (UTC)']) ? Carbon::parse($row['Created (UTC)']) : null,
            'type'                   => $this->mapTransactionType($row['Type'] ?? '')->value,
            'gateway_customer_id'    => $row['Customer ID'],
            'description'            => $row['Description'] ?? null,
            'payment_method'         => $row['Card Brand'],
            'metadata'               => empty($metadata) ? null : json_encode($metadata),
            'gateway_message'        => $row['Description'] ?? null,
            'created_at'             => now(),
            'updated_at'             => now(),
        ];
    }

    #[Override]
    public function mapTransactionStatus(string $status): ?TransactionStatus
    {
        return match (strtolower($status)) {
            'succeeded', 'available'    => TransactionStatus::COMPLETED,
            'pending'                   => TransactionStatus::PENDING,
            'failed'                    => TransactionStatus::FAILED,
            'canceled'                  => TransactionStatus::CANCELED,
            default                     => throw new UnmappedGatewayDataException("Unknown Transaction Status {$status} on Stripe"),
        };
    }

    #[Override]
    public function mapTransactionType(string $type): ?TransactionType
    {
        return match (strtolower($type)) {
            'charge', 'payment'             => TransactionType::CHARGE,
            'refund'                        => TransactionType::REFUND,
            'adjustment'                    => TransactionType::CHARGEBACK,
            'payout', 'transfer'            => TransactionType::PAYOUT,
            'stripe_fee', 'network_cost'    => TransactionType::FEE,
            'reserve_transaction'           => TransactionType::HOLD,
            default                         => throw new UnmappedGatewayDataException("Unknown Transaction Type {$type} on Stripe"),
        };
    }
}