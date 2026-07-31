<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    protected $table = 'transactions';
    protected $fillable = [
        'import_batch_id',
        'gateway',
        'gateway_transaction_id',
        'amount',
        'currency',
        'status',
        'payment_date',
        'gateway_message',
        'fee',
        'net_amount',
        'customer_id'
    ];
    
    protected $casts = [
        'payment_date' => 'datetime',
        'status' => TransactionStatus::class,
    ];

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }
    
    public function importBatch(): BelongsTo
    {
        return $this->belongsTo(ImportBatch::class);
    }
}
