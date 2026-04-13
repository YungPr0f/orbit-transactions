<?php

namespace App\Models;

use App\Observers\TransactionObserver;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Testing\Fluent\Concerns\Has;

class Transaction extends Model
{
    //
    use HasUuids;

    protected $fillable = [
        'id', 'user_id', 'wallet_id',
        'amount', 'type', 'status',
        'reference', 'idempotency_key',
        'metadata'
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'metadata' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::observe(TransactionObserver::class);
    }

    public function wallet()
    {
        return $this->belongsTo(Wallet::class);
    }
}
