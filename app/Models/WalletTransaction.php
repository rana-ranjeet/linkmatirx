<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WalletTransaction extends Model
{
    protected $fillable = [
        'buyer_wallet_id',
        'user_id',
        'payment_transaction_id',
        'order_id',
        'transaction_id',
        'idempotency_key',
        'type',
        'status',
        'amount_paise',
        'opening_balance_paise',
        'closing_balance_paise',
        'payment_method',
        'gateway_order_id',
        'gateway_payment_id',
        'gateway_refund_id',
        'description',
        'metadata',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'paid_at' => 'datetime',
        ];
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(BuyerWallet::class, 'buyer_wallet_id');
    }

    public function paymentTransaction(): BelongsTo
    {
        return $this->belongsTo(PaymentTransaction::class);
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
