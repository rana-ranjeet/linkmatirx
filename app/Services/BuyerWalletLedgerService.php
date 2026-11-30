<?php

namespace App\Services;

use App\Models\BuyerWallet;
use App\Models\Order;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BuyerWalletLedgerService
{
    public function wallet(User $user, string $currency = 'INR'): BuyerWallet
    {
        return BuyerWallet::firstOrCreate([
            'user_id' => $user->id,
            'currency' => strtoupper($currency),
        ]);
    }

    public function availableBalance(BuyerWallet $wallet): int
    {
        $reserved = $wallet->transactions()
            ->where('type', 'debit')
            ->where('status', 'pending')
            ->sum('amount_paise');

        return max(0, $wallet->balance_paise - $reserved);
    }

    public function reserveOrderDebit(User $buyer, Order $order, int $amountPaise): ?WalletTransaction
    {
        if ($amountPaise === 0) {
            return null;
        }

        return DB::transaction(function () use ($buyer, $order, $amountPaise): WalletTransaction {
            $wallet = BuyerWallet::query()
                ->where('user_id', $buyer->id)
                ->where('currency', $order->currency)
                ->lockForUpdate()
                ->firstOrFail();
            $idempotencyKey = 'order:'.$order->id.':wallet-debit';
            $existing = WalletTransaction::where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                abort_unless($existing->amount_paise === $amountPaise, 409, 'This order already has a different wallet reservation.');

                return $existing;
            }

            if ($this->availableBalance($wallet) < $amountPaise) {
                throw ValidationException::withMessages([
                    'use_wallet' => 'Your available wallet balance changed. Review the amount and try again.',
                ]);
            }

            return $wallet->transactions()->create([
                'user_id' => $buyer->id,
                'order_id' => $order->id,
                'transaction_id' => (string) Str::uuid(),
                'idempotency_key' => $idempotencyKey,
                'type' => 'debit',
                'status' => 'pending',
                'amount_paise' => $amountPaise,
                'payment_method' => 'wallet',
                'description' => 'Wallet payment for order #'.$order->id,
            ]);
        });
    }

    public function settleOrderDebit(Order $order, PaymentTransaction $payment): void
    {
        DB::transaction(function () use ($order, $payment): void {
            $debit = WalletTransaction::where('idempotency_key', 'order:'.$order->id.':wallet-debit')
                ->lockForUpdate()
                ->first();
            if (! $debit || $debit->status === 'successful') {
                return;
            }
            if ($debit->status !== 'pending') {
                abort(409, 'The wallet reservation is no longer active.');
            }

            $wallet = BuyerWallet::query()->lockForUpdate()->findOrFail($debit->buyer_wallet_id);
            abort_if($wallet->balance_paise < $debit->amount_paise, 409, 'The wallet balance is no longer sufficient to settle this order.');

            $openingBalance = $wallet->balance_paise;
            $closingBalance = $openingBalance - $debit->amount_paise;
            $wallet->update([
                'balance_paise' => $closingBalance,
                'spent_paise' => $wallet->spent_paise + $debit->amount_paise,
            ]);
            $debit->update([
                'payment_transaction_id' => $payment->id,
                'status' => 'successful',
                'opening_balance_paise' => $openingBalance,
                'closing_balance_paise' => $closingBalance,
                'paid_at' => now(),
            ]);
        });
    }

    public function releaseOrderDebit(Order $order): void
    {
        WalletTransaction::where('idempotency_key', 'order:'.$order->id.':wallet-debit')
            ->where('status', 'pending')
            ->update(['status' => 'canceled']);
    }

    public function creditDeposit(WalletTransaction $transaction, string $paymentId, ?string $paymentMethod = null): bool
    {
        return DB::transaction(function () use ($transaction, $paymentId, $paymentMethod): bool {
            $locked = WalletTransaction::query()->lockForUpdate()->findOrFail($transaction->id);
            if ($locked->status === 'successful') {
                return $locked->gateway_payment_id === $paymentId;
            }
            if ($locked->type !== 'credit' || ! in_array($locked->status, ['pending', 'canceled'], true) || $paymentId === '') {
                return false;
            }
            if (WalletTransaction::where('gateway_payment_id', $paymentId)->whereKeyNot($locked->id)->exists()) {
                return false;
            }

            $wallet = BuyerWallet::query()->lockForUpdate()->findOrFail($locked->buyer_wallet_id);
            $openingBalance = $wallet->balance_paise;
            $closingBalance = $openingBalance + $locked->amount_paise;
            $wallet->update([
                'balance_paise' => $closingBalance,
                'credited_paise' => $wallet->credited_paise + $locked->amount_paise,
            ]);
            $locked->update([
                'status' => 'successful',
                'gateway_payment_id' => $paymentId,
                'payment_method' => $paymentMethod ?: 'razorpay',
                'opening_balance_paise' => $openingBalance,
                'closing_balance_paise' => $closingBalance,
                'paid_at' => now(),
            ]);

            return true;
        });
    }

    public function failDeposit(WalletTransaction $transaction, string $reason): void
    {
        DB::transaction(function () use ($transaction, $reason): void {
            $locked = WalletTransaction::query()->lockForUpdate()->findOrFail($transaction->id);
            if ($locked->type !== 'credit' || $locked->status !== 'pending') {
                return;
            }

            $locked->update([
                'status' => 'failed',
                'metadata' => ['failure_reason' => $reason],
            ]);
        });
    }

    public function noteDepositAttemptFailure(WalletTransaction $transaction, string $reason): void
    {
        DB::transaction(function () use ($transaction, $reason): void {
            $locked = WalletTransaction::query()->lockForUpdate()->findOrFail($transaction->id);
            if ($locked->status !== 'pending') {
                return;
            }
            $metadata = $locked->metadata ?? [];
            $metadata['last_attempt_failure'] = $reason;
            $locked->update(['metadata' => $metadata]);
        });
    }

    public function cancelDeposit(WalletTransaction $transaction): bool
    {
        return DB::transaction(function () use ($transaction): bool {
            $locked = WalletTransaction::query()->lockForUpdate()->findOrFail($transaction->id);
            if ($locked->type !== 'credit' || $locked->status !== 'pending') {
                return false;
            }

            $locked->update(['status' => 'canceled']);

            return true;
        });
    }

    public function creditRefund(Order $order, PaymentTransaction $payment, string $refundId, int $amountPaise): bool
    {
        return DB::transaction(function () use ($order, $payment, $refundId, $amountPaise): bool {
            $wallet = BuyerWallet::query()
                ->where('user_id', $order->advertiser_id)
                ->where('currency', $order->currency)
                ->lockForUpdate()
                ->firstOrCreate([
                    'user_id' => $order->advertiser_id,
                    'currency' => $order->currency,
                ]);
            $existingRefund = WalletTransaction::where('gateway_refund_id', $refundId)->first();
            if ($existingRefund) {
                return $existingRefund->payment_transaction_id === $payment->id
                    && $existingRefund->amount_paise === $amountPaise;
            }
            $alreadyRefunded = WalletTransaction::where('payment_transaction_id', $payment->id)
                ->where('type', 'refund')
                ->where('status', 'successful')
                ->sum('amount_paise');
            if ($amountPaise < 1 || $amountPaise > $payment->gateway_amount_cents - $alreadyRefunded) {
                return false;
            }

            $openingBalance = $wallet->balance_paise;
            $closingBalance = $openingBalance + $amountPaise;
            $wallet->update([
                'balance_paise' => $closingBalance,
                'credited_paise' => $wallet->credited_paise + $amountPaise,
            ]);
            $wallet->transactions()->create([
                'user_id' => $order->advertiser_id,
                'payment_transaction_id' => $payment->id,
                'order_id' => $order->id,
                'transaction_id' => (string) Str::uuid(),
                'type' => 'refund',
                'status' => 'successful',
                'amount_paise' => $amountPaise,
                'opening_balance_paise' => $openingBalance,
                'closing_balance_paise' => $closingBalance,
                'payment_method' => 'razorpay',
                'gateway_refund_id' => $refundId,
                'description' => 'Refund for order #'.$order->id,
                'paid_at' => now(),
            ]);

            return true;
        });
    }
}
