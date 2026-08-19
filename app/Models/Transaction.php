<?php

namespace App\Models;

use App\Enums\GatewayType;
use App\Enums\TransactionStatus;
use App\Enums\TransactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    protected $table = 'transactions';

    protected $fillable = [
        'import_batch_id',
        'customer_id',
        'gateway',
        'gateway_transaction_id',
        'amount',
        'fee',
        'net_amount',
        'currency',
        'status',
        'payment_date',
        'type',
        'gateway_customer_id',
        'description',
        'payment_method',
        'metadata',
        'gateway_message',
    ];

    protected $casts = [
        'payment_date'  => 'datetime',
        'status'        => TransactionStatus::class,
        'type'          => TransactionType::class,
        'gateway'       => GatewayType::class,
        'metadata'      => 'array',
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
