<?php

namespace App\Livewire;

use App\Enums\ImportBatchStatus;
use App\Models\ImportBatch;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Livewire\Component;

class ImportProgress extends Component
{
    public int $importId;
    public int $progress = 0;
    public int $prepProgress = 0;
    public ImportBatchStatus $status = ImportBatchStatus::PENDING;
    public ?string $jobBatchId = null;
    public ImportBatch $importBatch;
    public string $totalTime = "N/A";

    public function mount(int $importId)
    {
        $this->importId = $importId;
        $this->importBatch = ImportBatch::query()->find($this->importId);
        $this->updateProgress();
    }

    public function updateProgress()
    {
        $this->importBatch = ImportBatch::query()->find($this->importId);

        if (!$this->importBatch) {
            return;
        }

        $this->jobBatchId = $this->importBatch->job_batch_id;

        if ($this->importBatch->status === ImportBatchStatus::PREPARING) {
            $prepData = Cache::get("import:{$this->importId}:prep_progress");
            if ($prepData) {
                $this->prepProgress = $prepData['percentage'] ?? 0;
            }
        } elseif (in_array($this->importBatch->status, [ImportBatchStatus::PROCESSING, ImportBatchStatus::COMPLETED, ImportBatchStatus::COMPLETED_ERROR])) {
            $this->prepProgress = 100;
        }

        if ($this->jobBatchId) {
            $batch = Bus::findBatch($this->jobBatchId);
            
            if ($batch) {
                $this->progress = $batch->progress(); 

                if ($batch->finished()) {
                    $this->progress = 100;

                    if ($this->importBatch->imported_at && $this->importBatch->started_at) {
                        $startedAt = Carbon::parse($this->importBatch->started_at);
                        $importedAt = Carbon::parse($this->importBatch->imported_at);
                        $seconds = $importedAt->diffInSeconds($startedAt);

                        $hours = floor($seconds / 3600);
                        $minutes = floor(($seconds % 3600) / 60);
                        $remainingSeconds = $seconds % 60;

                        $parts = [];
                        if ($hours > 0) {
                            $parts[] = $hours . 'h';
                        }
                        if ($minutes > 0) {
                            $parts[] = $minutes . 'm';
                        }
                        if ($remainingSeconds > 0 || empty($parts)) {
                            $parts[] = $remainingSeconds . 's';
                        }
                
                        $this->totalTime = implode(' ', $parts);
                    }
                }
            }
        }
    }

    public function cancelImport()
    {
        if ($this->jobBatchId) {
            Bus::findBatch($this->jobBatchId)?->cancel();
            
            ImportBatch::query()->where('id', $this->importId)->update([
                'status'    => ImportBatchStatus::CANCELLED,
                'failed_at' => now(),
            ]);
            $this->importBatch = ImportBatch::query()->find($this->importId);            
        }
    }

    public function render()
    {
        return view('livewire.import-progress');
    }
}