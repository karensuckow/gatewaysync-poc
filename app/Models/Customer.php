<?php

namespace App\Models;

use App\Models\Transaction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    protected $table = 'customers';
    protected $fillable = ['name', 'email'];

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
