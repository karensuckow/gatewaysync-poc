<?php

namespace App\Models;

use App\Enums\ImportBatchStatus;
use App\Models\FailedImportRow;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ImportBatch extends Model
{
    protected $table = 'import_batches';
    protected $fillable = [
        'file_name',
        'original_file_name',
        'gateway',
        'status',
        'imported_at',
        'failed_at',
        'job_batch_id',
        'successful_rows',
        'failed_rows',
        'started_at',
        'total_rows'
    ];
    
    protected $casts = [
        'imported_at'   => 'datetime',
        'failed_at'     => 'datetime',
        'status'        => ImportBatchStatus::class,
    ];

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function failedImportRows(): HasMany
    {
        return $this->hasMany(FailedImportRow::class);
    }
}
