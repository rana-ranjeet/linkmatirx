<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayoutHistory extends Model
{
    protected $fillable = [
        'order_id',
        'publisher_id',
        'reviewed_by',
        'idempotency_key',
        'provider_account_id',
        'provider_transfer_id',
        'amount_cents',
        'commission_cents',
        'currency',
        'status',
        'failure_reason',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
            'provider_account_id' => 'encrypted',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'publisher_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
