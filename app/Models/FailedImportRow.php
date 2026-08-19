<?php

namespace App\Models;

use App\Models\ImportBatch;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FailedImportRow extends Model
{
    protected $table = 'failed_import_rows';

    protected $fillable = [
        'import_batch_id',
        'raw_data',
        'row_number',
        'error_message',
        'gateway',
        'resolved',
        'resolved_at',
    ];

    protected $casts = [
        'resolved'      => 'boolean',
        'resolved_at'   => 'datetime',
        'raw_data'      => 'array',
    ];

    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class);
    }
}