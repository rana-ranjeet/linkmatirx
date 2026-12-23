<?php

namespace App\Http\Controllers\Publisher;

use App\Http\Controllers\Controller;
use App\Models\PublisherPayoutRequest;
use App\Models\User;
use App\Services\PublisherBalanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(Request $request, PublisherBalanceService $balances): View
    {
        $publisher = $request->user();

        return view('publisher.payments.index', [
            'balances' => $balances->summaries($publisher),
            'profile' => $publisher->publisherProfile,
            'earnings' => $publisher->publisherEarnings()
                ->with(['order.website', 'transaction'])
                ->latest()
                ->paginate(15, ['*'], 'earnings_page'),
            'payouts' => $publisher->payoutRequests()
                ->latest()
                ->paginate(15, ['*'], 'payouts_page'),
            'requestToken' => (string) Str::uuid(),
        ]);
    }

    public function requestPayout(Request $request, PublisherBalanceService $balances): RedirectResponse
    {
        $publisher = $request->user();
        $summary = $balances->summaries($publisher);

        $validated = $request->validate([
            'request_token' => ['required', 'uuid'],
            'currency' => ['required', 'string', 'size:3', Rule::in($summary->keys()->all())],
            'amount' => ['required', 'regex:/^\d{1,12}(?:\.\d{1,2})?$/'],
            'upi_id' => ['required', 'string', 'regex:/^[A-Za-z0-9._-]{2,100}@[A-Za-z0-9.-]{2,100}$/'],
        ]);
        $amountCents = $this->toMinorUnits($validated['amount']);
        abort_if($amountCents < 1, 422, 'Enter a payout amount greater than zero.');

        DB::transaction(function () use ($publisher, $validated, $amountCents): void {
            User::query()->lockForUpdate()->findOrFail($publisher->id);
            $existing = PublisherPayoutRequest::where('request_token', $validated['request_token'])->first();
            if ($existing) {
                abort_unless($existing->publisher_id === $publisher->id, 404);

                return;
            }

            $earned = $publisher->publisherEarnings()
                ->where('currency', $validated['currency'])
                ->where('status', 'available')
                ->sum('payable_cents');
            $reserved = $publisher->payoutRequests()
                ->where('currency', $validated['currency'])
                ->whereIn('status', ['pending', 'approved', 'paid'])
                ->sum('amount_cents');
            if ($amountCents > max(0, $earned - $reserved)) {
                throw ValidationException::withMessages([
                    'amount' => 'The requested payout exceeds your available balance.',
                ]);
            }

            $payout = $publisher->payoutRequests()->create([
                'request_token' => $validated['request_token'],
                'amount_cents' => $amountCents,
                'currency' => strtoupper($validated['currency']),
                'status' => 'pending',
                'upi_id' => $validated['upi_id'],
            ]);
            app(\App\Services\FinancialLedgerService::class)->record(
                'publisher_withdrawal_requested',
                'payout-'.$payout->id.'-requested',
                $amountCents,
                strtoupper($validated['currency']),
                actor: $publisher,
                publisherCents: $amountCents,
                details: ['payout_request_id' => $payout->id],
                publisher: $publisher,
            );
        });

        return back()->with('status', 'Payout request submitted for admin review.');
    }

    private function toMinorUnits(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }
}
