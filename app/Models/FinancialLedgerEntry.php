<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class FinancialLedgerEntry extends Model
{
    protected $fillable = [
        'order_id',
        'publisher_id',
        'actor_id',
        'entry_type',
        'amount_cents',
        'commission_cents',
        'publisher_cents',
        'currency',
        'idempotency_key',
        'details',
    ];

    protected function casts(): array
    {
        return ['details' => 'array'];
    }

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Financial ledger entries are immutable.'));
        static::deleting(fn () => throw new LogicException('Financial ledger entries are immutable.'));
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'publisher_id');
    }
}
