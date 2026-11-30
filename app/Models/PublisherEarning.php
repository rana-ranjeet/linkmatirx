<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublisherEarning extends Model
{
    protected $fillable = [
        'payment_transaction_id',
        'order_id',
        'publisher_id',
        'gross_amount_cents',
        'commission_cents',
        'payable_cents',
        'currency',
        'status',
        'available_at',
        'transferred_at',
    ];

    protected function casts(): array
    {
        return [
            'available_at' => 'datetime',
            'transferred_at' => 'datetime',
        ];
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class, 'payment_transaction_id');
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
