<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;

class PublisherBalanceService
{
    public function summaries(User $publisher): Collection
    {
        $earnings = $publisher->publisherEarnings()
            ->selectRaw('currency, status, SUM(payable_cents) as amount_cents')
            ->groupBy('currency', 'status')
            ->get()
            ->groupBy('currency');
        $payouts = $publisher->payoutRequests()
            ->selectRaw('currency, status, SUM(amount_cents) as amount_cents')
            ->groupBy('currency', 'status')
            ->get()
            ->groupBy('currency');

        return $earnings->keys()
            ->merge($payouts->keys())
            ->unique()
            ->sort()
            ->mapWithKeys(function (string $currency) use ($earnings, $payouts, $publisher): array {
                $earned = $earnings->get($currency, collect())->keyBy('status');
                $requested = $payouts->get($currency, collect())->keyBy('status');
                $amount = fn (Collection $rows, string $status): int => (int) ($rows->get($status)?->amount_cents ?? 0);
                $availableEarnings = $amount($earned, 'available');
                $reserved = $amount($requested, 'pending') + $amount($requested, 'approved') + $amount($requested, 'paid');

                return [$currency => [
                    'pending_orders_count' => $publisher->publishedOrders()
                        ->where('currency', $currency)
                        ->where('payment_status', 'pending')
                        ->count(),
                    'currency' => $currency,
                    'total_earnings_cents' => $amount($earned, 'pending')
                        + $amount($earned, 'held')
                        + $amount($earned, 'pending_release')
                        + $availableEarnings
                        + $amount($earned, 'transfer_pending')
                        + $amount($earned, 'transferred'),
                    'pending_earnings_cents' => $amount($earned, 'pending'),
                    'held_cents' => $amount($earned, 'held'),
                    'pending_release_cents' => $amount($earned, 'pending_release'),
                    'processing_cents' => $amount($earned, 'transfer_pending') + $amount($requested, 'approved'),
                    'available_cents' => max(0, $availableEarnings - $reserved),
                    'pending_payout_cents' => $amount($requested, 'pending') + $amount($requested, 'approved'),
                    'total_withdrawn_cents' => $amount($earned, 'transferred') + $amount($requested, 'paid'),
                ]];
            });
    }
}
