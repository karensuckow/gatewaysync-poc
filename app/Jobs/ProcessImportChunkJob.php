<?php

namespace App\Jobs;

use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProcessImportChunkJob implements ShouldQueue
{
    use Queueable, Dispatchable, InteractsWithQueue, Batchable, SerializesModels;

    public $timeout = 900;

    public function __construct(
        public readonly string $chunkPath,
        public readonly string $strategyClass,
        public readonly int $importBatchId
    ) {}

    public function handle(): void
    {
        if ($this->batch() && $this->batch()->canceled()) {
            return;
        }

        $strategy = app($this->strategyClass);

        $fileContent = Storage::disk('local')->get($this->chunkPath);
        $chunkData = json_decode($fileContent, true);

        try {
            $strategy->preload($chunkData);

            $metrics = $strategy->processChunk($chunkData, $this->importBatchId);

            DB::table('import_batches')
                ->where('id', $this->importBatchId)
                ->incrementEach([
                    'successful_rows' => $metrics['success'],
                    'failed_rows'     => $metrics['fail'],
                ]);

        } finally {
            Storage::disk('local')->delete($this->chunkPath);
        }
    }
}