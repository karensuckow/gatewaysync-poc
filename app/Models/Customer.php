<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $table = 'customers';
    protected $fillable = ['name', 'email'];

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }
}
