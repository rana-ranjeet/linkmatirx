<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PaymentTransaction extends Model
{
    protected $fillable = [
        'order_id',
        'publisher_id',
        'gateway',
        'amount_cents',
        'gateway_amount_cents',
        'commission_cents',
        'publisher_earning_cents',
        'commission_percent',
        'currency',
        'status',
        'gateway_order_id',
        'gateway_payment_id',
        'transfer_id',
        'failure_reason',
        'paid_at',
    ];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime'];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'publisher_id');
    }

    public function earning(): HasOne
    {
        return $this->hasOne(PublisherEarning::class);
    }
}
