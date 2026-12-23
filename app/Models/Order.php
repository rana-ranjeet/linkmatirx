<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'advertiser_id',
        'publisher_id',
        'website_id',
        'service',
        'article_option',
        'amount_cents',
        'currency',
        'status',
        'stripe_checkout_session_id',
        'stripe_payment_intent_id',
        'razorpay_order_id',
        'razorpay_payment_id',
        'brief',
        'destination_url',
        'anchor_text',
        'project_name',
        'paid_at',
        'payment_status',
        'order_status',
        'payout_status',
        'transaction_id',
        'publisher_amount_cents',
        'platform_commission_cents',
        'payout_transaction_id',
        'payout_completed_at',
        'refund_transaction_id',
        'refund_request_id',
        'refund_status',
        'work_status',
        'work_submitted_at',
        'buyer_approved_at',
        'release_at',
        'dispute_status',
        'dispute_reason',
        'dispute_resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'paid_at' => 'datetime',
            'payout_completed_at' => 'datetime',
            'work_submitted_at' => 'datetime',
            'buyer_approved_at' => 'datetime',
            'release_at' => 'datetime',
            'dispute_resolved_at' => 'datetime',
        ];
    }

    public function advertiser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'advertiser_id');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'publisher_id');
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }

    public function messages(): HasMany
    {
        return $this->hasMany(OrderMessage::class);
    }

    public function article(): HasOne
    {
        return $this->hasOne(OrderArticle::class);
    }

    public function paymentTransaction(): HasOne
    {
        return $this->hasOne(PaymentTransaction::class);
    }

    public function walletTransactions(): HasMany
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function payoutHistories(): HasMany
    {
        return $this->hasMany(PayoutHistory::class);
    }

    public function histories(): HasMany
    {
        return $this->hasMany(OrderHistory::class);
    }

    public function manualPaymentSubmissions(): HasMany
    {
        return $this->hasMany(ManualPaymentSubmission::class);
    }

    public function financialLedgerEntries(): HasMany
    {
        return $this->hasMany(FinancialLedgerEntry::class);
    }
}
