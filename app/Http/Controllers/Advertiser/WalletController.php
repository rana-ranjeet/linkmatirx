<?php

namespace App\Http\Controllers\Advertiser;

use App\Http\Controllers\Controller;
use App\Models\BuyerWallet;
use App\Models\PaymentSetting;
use App\Models\WalletTransaction;
use App\Services\BuyerWalletLedgerService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\View\View;

class WalletController extends Controller
{
    public function index(Request $request, BuyerWalletLedgerService $ledger): View
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
            'type' => ['nullable', 'in:credit,debit,refund'],
            'status' => ['nullable', 'in:pending,successful,failed,canceled'],
        ]);
        $wallet = $ledger->wallet($request->user());
        $transactions = $wallet->transactions()
            ->when($validated['from_date'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($validated['to_date'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->when($validated['type'] ?? null, fn ($query, $type) => $query->where('type', $type))
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('advertiser.wallet.index', [
            'wallet' => $wallet,
            'availableBalancePaise' => $ledger->availableBalance($wallet),
            'totalAddedPaise' => $wallet->transactions()->where('type', 'credit')->where('status', 'successful')->sum('amount_paise'),
            'totalSpentPaise' => $wallet->transactions()->where('type', 'debit')->where('status', 'successful')->sum('amount_paise'),
            'pendingTransactions' => $wallet->transactions()->where('status', 'pending')->count(),
            'recentTransactions' => $wallet->transactions()->latest()->limit(5)->get(),
            'transactions' => $transactions,
            'settings' => PaymentSetting::current(),
            'requestToken' => (string) Str::uuid(),
            'filters' => $validated,
        ]);
    }

    public function deposit(Request $request, BuyerWalletLedgerService $ledger): View|RedirectResponse
    {
        $validated = $request->validate([
            'amount' => ['required', 'regex:/^\d{1,8}(?:\.\d{1,2})?$/'],
            'request_token' => ['required', 'uuid'],
        ]);
        $amountPaise = $this->toPaise($validated['amount']);
        $settings = PaymentSetting::current();
        abort_if(
            $amountPaise < $settings->minimum_wallet_topup_paise
                || $amountPaise > $settings->maximum_wallet_topup_paise,
            422,
            'The top-up amount is outside the configured wallet limits.',
        );
        abort_if(blank($settings->razorpayKeyId()) || blank(config('services.razorpay.secret')), 503, 'Razorpay is not configured for wallet deposits.');

        $wallet = $ledger->wallet($request->user());
        $existing = WalletTransaction::where('idempotency_key', 'wallet-deposit:'.$validated['request_token'])->first();
        if ($existing) {
            abort_unless($existing->user_id === $request->user()->id, 404);
            abort_unless($existing->status === 'pending' && $existing->gateway_order_id, 409, 'This deposit request has already been processed.');

            return $this->checkoutView($request, $existing);
        }

        $transaction = DB::transaction(function () use ($wallet, $request, $validated, $amountPaise): WalletTransaction {
            $lockedWallet = BuyerWallet::query()->lockForUpdate()->findOrFail($wallet->id);
            $idempotencyKey = 'wallet-deposit:'.$validated['request_token'];
            $existingTransaction = WalletTransaction::where('idempotency_key', $idempotencyKey)->first();
            if ($existingTransaction) {
                abort_unless($existingTransaction->user_id === $request->user()->id, 404);

                return $existingTransaction;
            }

            return $lockedWallet->transactions()->create([
                'user_id' => $request->user()->id,
                'transaction_id' => (string) Str::uuid(),
                'idempotency_key' => $idempotencyKey,
                'type' => 'credit',
                'status' => 'pending',
                'amount_paise' => $amountPaise,
                'payment_method' => 'razorpay',
                'description' => 'Wallet deposit',
            ]);
        });

        if ($transaction->gateway_order_id) {
            return $this->checkoutView($request, $transaction);
        }

        try {
            $razorpayOrder = $this->razorpayRequest('post', '/orders', [
                'amount' => $amountPaise,
                'currency' => 'INR',
                'receipt' => 'lvw-'.substr(str_replace('-', '', $transaction->transaction_id), 0, 30),
                'notes' => [
                    'linkmetrics_wallet_transaction_id' => (string) $transaction->id,
                    'buyer_id' => (string) $request->user()->id,
                ],
            ]);
        } catch (ConnectionException|RequestException $exception) {
            $ledger->failDeposit($transaction, 'Razorpay checkout creation failed.');
            throw $exception;
        }

        abort_if(blank($razorpayOrder['id'] ?? null), 502, 'Razorpay did not return a payment order ID.');
        $transaction->update(['gateway_order_id' => $razorpayOrder['id']]);

        return $this->checkoutView($request, $transaction);
    }

    public function verifyDeposit(Request $request, WalletTransaction $walletTransaction, BuyerWalletLedgerService $ledger): RedirectResponse|\Illuminate\Http\Response|\Illuminate\Http\JsonResponse
    {
        abort_unless($walletTransaction->user_id === $request->user()->id, 404);
        $validated = $request->validate([
            'razorpay_payment_id' => ['required', 'string', 'max:100'],
            'razorpay_order_id' => ['required', 'string', 'max:100'],
            'razorpay_signature' => ['required', 'string', 'size:64'],
        ]);
        abort_unless(
            hash_equals((string) $walletTransaction->gateway_order_id, $validated['razorpay_order_id']),
            422,
            'Payment order does not match this wallet deposit.',
        );

        abort_if(blank(config('services.razorpay.secret')), 503, 'Razorpay payment verification is not configured.');
        $secret = (string) config('services.razorpay.secret');
        $expectedSignature = hash_hmac(
            'sha256',
            $validated['razorpay_order_id'].'|'.$validated['razorpay_payment_id'],
            $secret,
        );
        abort_unless(hash_equals($expectedSignature, $validated['razorpay_signature']), 422, 'Razorpay payment signature is invalid.');

        $payment = $this->razorpayRequest('get', '/payments/'.$validated['razorpay_payment_id']);
        if (($payment['status'] ?? null) === 'failed') {
            $ledger->noteDepositAttemptFailure($walletTransaction, (string) ($payment['error_description'] ?? 'Razorpay payment failed.'));
            abort(422, 'Razorpay payment failed.');
        }
        abort_unless(
            ($payment['order_id'] ?? null) === $walletTransaction->gateway_order_id
                && ($payment['status'] ?? null) === 'captured'
                && (int) ($payment['amount'] ?? 0) === $walletTransaction->amount_paise
                && strtoupper((string) ($payment['currency'] ?? '')) === $walletTransaction->wallet->currency,
            422,
            'Razorpay payment details do not match this wallet deposit.',
        );
        abort_unless(
            $ledger->creditDeposit($walletTransaction, $validated['razorpay_payment_id'], $payment['method'] ?? null),
            409,
            'This wallet deposit could not be credited.',
        );

        if ($request->expectsJson()) {
            return response()->json(['redirect' => route('advertiser.wallet.index')]);
        }

        return redirect()->route('advertiser.wallet.index')->with('status', 'Wallet deposit confirmed.');
    }

    public function cancelDeposit(Request $request, WalletTransaction $walletTransaction, BuyerWalletLedgerService $ledger): RedirectResponse
    {
        abort_unless($walletTransaction->user_id === $request->user()->id, 404);
        abort_unless($ledger->cancelDeposit($walletTransaction), 409, 'This wallet deposit has already been processed.');

        return redirect()->route('advertiser.wallet.index')->with('status', 'The pending wallet deposit was canceled.');
    }

    public function resumeDeposit(Request $request, WalletTransaction $walletTransaction): View
    {
        abort_unless($walletTransaction->user_id === $request->user()->id, 404);
        abort_unless(
            $walletTransaction->type === 'credit'
                && $walletTransaction->status === 'pending'
                && filled($walletTransaction->gateway_order_id),
            404,
        );

        return $this->checkoutView($request, $walletTransaction);
    }

    private function checkoutView(Request $request, WalletTransaction $transaction): View
    {
        return view('advertiser.wallet.checkout', [
            'transaction' => $transaction,
            'razorpayKey' => PaymentSetting::current()->razorpayKeyId(),
            'verifyUrl' => route('advertiser.wallet.deposits.verify', $transaction),
        ]);
    }

    private function razorpayRequest(string $method, string $path, array $payload = []): array
    {
        return Http::baseUrl(rtrim(config('services.razorpay.base_url'), '/'))
            ->withBasicAuth(
                (string) PaymentSetting::current()->razorpayKeyId(),
                (string) config('services.razorpay.secret'),
            )
            ->acceptJson()
            ->asJson()
            ->timeout(15)
            ->send(strtoupper($method), $path, $method === 'get' ? [] : ['json' => $payload])
            ->throw()
            ->json();
    }

    private function toPaise(string $amount): int
    {
        [$rupees, $paise] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $rupees * 100) + (int) str_pad($paise, 2, '0');
    }
}
