<?php

namespace App\Jobs;

use Throwable;
use App\Models\ImportBatch;
use App\Enums\ImportBatchStatus;
use App\Services\Gateways\Contracts\GatewayStrategyInterface;
use App\Services\Parsers\Contracts\FileParserInterface;
use Illuminate\Bus\Batch;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\LazyCollection;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class PrepareImportBatchJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 500; 

    public function __construct(
        private readonly ImportBatch $importBatch,
        private readonly string $filepath,
        private readonly GatewayStrategyInterface $gatewayStrategy,
        private readonly int $chunkSize,
        private readonly string $separator
    ) {}

    public function handle(FileParserInterface $parser): void
    {
        $this->importBatch->update(['status' => ImportBatchStatus::PREPARING]);

        $lazyLines = LazyCollection::make(function () use ($parser) {
            return $parser->parse($this->filepath, $this->separator);
        });

        $jobs = [];
        $chunksPrepared = 0;
        $totalChunks = ceil($this->importBatch->total_rows / $this->chunkSize);

        $lazyLines->chunk($this->chunkSize)->each(function (LazyCollection $chunk) use (&$jobs, &$chunksPrepared, $totalChunks) {
            $chunksPrepared++;

            $chunkNumber = str_pad($chunksPrepared, 5, '0', STR_PAD_LEFT);
            $chunkPath = "imports/batches/{$this->importBatch->id}/chunks/chunk_{$chunkNumber}.json";

            Storage::disk('local')->put($chunkPath, json_encode($chunk->values()->toArray()));

            // Pass only the file path of the chunk to ProcessImportChunkJob, not the chunk's data itself,
            // to avoid keeping large arrays in memory and optimize memory usage during job dispatch. 
            $jobs[] = new ProcessImportChunkJob(
                chunkPath: $chunkPath,
                strategyClass: get_class($this->gatewayStrategy),
                importBatchId: $this->importBatch->id
            );

            Cache::put("import:{$this->importBatch->id}:prep_progress", [
                'current' => $chunksPrepared,
                'total' => $totalChunks,
                'percentage' => round(($chunksPrepared / $totalChunks) * 100)
            ], 3600);
        });
        
        $importId = $this->importBatch->id;
        $gatewayName = $this->gatewayStrategy->getGatewayType()->value;
        $batch = Bus::batch($jobs)
            ->name("Import-{$gatewayName}-{$importId}")
            ->catch(function(Batch $batch, Throwable $e) use ($importId) {
                ImportBatch::query()->where('id', $importId)
                    ->update([
                        'status'    => ImportBatchStatus::FAILED->value,
                        'failed_at' => now(),
                    ]);
            })
            ->finally(function(Batch $batch) use ($importId) {
                $importBatchF = ImportBatch::query()->find($importId);
                if ($importBatchF) {
                    $status = $importBatchF->failed_rows > 0 
                        ? ImportBatchStatus::COMPLETED_ERROR 
                        : ImportBatchStatus::COMPLETED;
                    $importBatchF->update([
                        'status'        => $status->value,
                        'imported_at'   => now(),
                    ]);
                }
            })
            ->dispatch();

        $this->importBatch->update([
            'job_batch_id'  => $batch->id,
            'status'        => ImportBatchStatus::PROCESSING,
        ]);
    }
}