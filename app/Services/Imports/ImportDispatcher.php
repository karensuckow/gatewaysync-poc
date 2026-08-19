<?php

namespace App\Services\Imports;

use App\Services\Parsers\Contracts\FileParserInterface;
use App\Services\Gateways\Contracts\GatewayStrategyInterface;
use App\Models\ImportBatch;
use App\Enums\ImportBatchStatus;
use App\Jobs\PrepareImportBatchJob;

class ImportDispatcher
{
    /**
     * Create a new class instance.
     */
    public function __construct(
        private readonly FileParserInterface $parser
    ) {}

    public function dispatch(
        string $filepath,
        string $originalFileName,
        GatewayStrategyInterface $gatewayStrategy,
        int $chunkSize = 1500
    ): ImportBatch
    {
        $separator = $gatewayStrategy->getGatewayType()->separator();
        $headers = $this->parser->getHeaders($filepath, $separator);
        
        $gatewayStrategy->validateHeaders($headers);
        $totalRows = $this->parser->totalRows($filepath, $separator, false);


        $importBatch = ImportBatch::create([
            'file_name'             => basename($filepath),
            'original_file_name'    => $originalFileName,
            'gateway'               => $gatewayStrategy->getGatewayType()->value,
            'status'                => ImportBatchStatus::PENDING,
            'job_batch_id'          => null,
            'total_rows'            => $totalRows,
            'started_at'            => now(),
        ]);

        PrepareImportBatchJob::dispatch(
            $importBatch,
            $filepath,
            $gatewayStrategy,
            $chunkSize,
            $separator,
        );

        return $importBatch;
    }
}
