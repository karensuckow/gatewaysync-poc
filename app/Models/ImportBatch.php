<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportBatch extends Model
{
    protected $table = 'import_batches';
    protected $fillable = [
        'file_name',
        'gateway',
        'status',
        'imported_at',
        'failed_at'
    ];
    
    protected $casts = [
        'imported_at' => 'datetime',
        'failed_at' => 'datetime',
        'status' => ImportBatchStatus::class,
    ];

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
