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
        'manual_upi_id',
        'manual_upi_payee_name',
        'commission_percent',
        'publisher_allocation_percent',
        'release_delay_hours',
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
            'publisher_allocation_percent' => 'decimal:2',
            'release_delay_hours' => 'integer',
            'automatic_transfers_enabled' => 'boolean',
            'minimum_wallet_topup_paise' => 'integer',
            'maximum_wallet_topup_paise' => 'integer',
        ];
    }

    public static function current(): self
    {
        return static::query()->firstOrCreate(['id' => 1], [
            'commission_percent' => 20,
            'publisher_allocation_percent' => 80,
            'release_delay_hours' => 48,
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
