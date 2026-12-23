<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PaymentSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentSettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.payments.settings', [
            'settings' => PaymentSetting::current(),
            'razorpayKeyId' => PaymentSetting::current()->razorpayKeyId(),
            'razorpaySecretConfigured' => filled(config('services.razorpay.secret')),
            'razorpayWebhookSecretConfigured' => filled(config('services.razorpay.webhook_secret')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'admin_bank_account_holder_name' => ['nullable', 'string', 'max:255'],
            'admin_bank_account_number' => ['nullable', 'string', 'regex:/^[0-9]{6,34}$/'],
            'admin_bank_name' => ['nullable', 'string', 'max:255'],
            'admin_ifsc_code' => ['nullable', 'string', 'regex:/^[A-Z]{4}0[A-Z0-9]{6}$/i'],
            'razorpay_key_id' => ['nullable', 'string', 'max:255'],
            'manual_upi_id' => ['nullable', 'string', 'regex:/^[A-Za-z0-9._-]{2,100}@[A-Za-z0-9.-]{2,100}$/'],
            'manual_upi_payee_name' => ['nullable', 'string', 'max:255'],
            'commission_percent' => ['required', 'numeric', 'between:0,100'],
            'publisher_allocation_percent' => ['required', 'numeric', 'between:0,100'],
            'release_delay_hours' => ['required', 'integer', 'between:1,8760'],
            'automatic_transfers_enabled' => ['required', 'boolean'],
            'minimum_wallet_topup' => ['required', 'regex:/^\d{1,8}(?:\.\d{1,2})?$/'],
            'maximum_wallet_topup' => ['required', 'regex:/^\d{1,8}(?:\.\d{1,2})?$/'],
        ]);
        if (abs((float) $validated['commission_percent'] + (float) $validated['publisher_allocation_percent'] - 100) > 0.001) {
            throw ValidationException::withMessages([
                'publisher_allocation_percent' => 'Admin commission and publisher allocation must total 100%.',
            ]);
        }
        $minimumTopupPaise = $this->toPaise($validated['minimum_wallet_topup']);
        $maximumTopupPaise = $this->toPaise($validated['maximum_wallet_topup']);
        if ($minimumTopupPaise < 100 || $maximumTopupPaise < $minimumTopupPaise) {
            throw ValidationException::withMessages([
                'maximum_wallet_topup' => 'The maximum top-up must be at least ₹1.00 and not less than the minimum top-up.',
            ]);
        }

        if ($request->boolean('automatic_transfers_enabled')
            && (blank($validated['razorpay_key_id'] ?? PaymentSetting::current()->razorpayKeyId())
                || blank(config('services.razorpay.secret')))) {
            throw ValidationException::withMessages([
                'automatic_transfers_enabled' => 'Configure the Razorpay Key ID and set RAZORPAY_KEY_SECRET in the server environment before enabling automatic transfers.',
            ]);
        }

        $settings = PaymentSetting::current();
        $attributes = $validated;
        unset($attributes['minimum_wallet_topup'], $attributes['maximum_wallet_topup']);
        $attributes['minimum_wallet_topup_paise'] = $minimumTopupPaise;
        $attributes['maximum_wallet_topup_paise'] = $maximumTopupPaise;
        foreach (['admin_bank_account_holder_name', 'admin_bank_account_number', 'admin_bank_name', 'admin_ifsc_code'] as $field) {
            if (! filled($request->input($field))) {
                unset($attributes[$field]);
            }
        }
        if (filled($attributes['admin_ifsc_code'] ?? null)) {
            $attributes['admin_ifsc_code'] = strtoupper($attributes['admin_ifsc_code']);
        }
        $attributes['automatic_transfers_enabled'] = $request->boolean('automatic_transfers_enabled');
        $settings->update($attributes);

        return back()->with('status', 'Payment settings saved.');
    }

    private function toPaise(string $amount): int
    {
        [$rupees, $paise] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $rupees * 100) + (int) str_pad($paise, 2, '0');
    }
}
