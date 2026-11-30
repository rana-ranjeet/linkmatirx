<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentSetting extends Model
{
    protected $fillable = [
        'admin_bank_account_holder_name',
        'admin_bank_account_number',
        'admin_bank_name',
        'admin_ifsc_code',
        'razorpay_key_id',
        'commission_percent',
        'automatic_transfers_enabled',
        'minimum_wallet_topup_paise',
        'maximum_wallet_topup_paise',
    ];

    protected function casts(): array
    {
        return [
            'admin_bank_account_holder_name' => 'encrypted',
            'admin_bank_account_number' => 'encrypted',
            'commission_percent' => 'decimal:2',
            'automatic_transfers_enabled' => 'boolean',
            'minimum_wallet_topup_paise' => 'integer',
            'maximum_wallet_topup_paise' => 'integer',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(['id' => 1], [
            'commission_percent' => 20,
            'automatic_transfers_enabled' => false,
            'minimum_wallet_topup_paise' => 10000,
            'maximum_wallet_topup_paise' => 10000000,
        ]);
    }

    public function razorpayKeyId(): ?string
    {
        return $this->razorpay_key_id ?: config('services.razorpay.key');
    }
}
