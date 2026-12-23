<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PublisherPayoutRequest extends Model
{
    protected $fillable = [
        'publisher_id',
        'reviewed_by',
        'request_token',
        'amount_cents',
        'currency',
        'status',
        'review_reason',
        'payout_reference',
        'reviewed_at',
        'paid_at',
        'account_holder_name',
        'bank_name',
        'account_number',
        'ifsc_code',
        'account_type',
        'upi_id',
    ];

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'paid_at' => 'datetime',
            'account_holder_name' => 'encrypted',
            'account_number' => 'encrypted',
            'upi_id' => 'encrypted',
        ];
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
