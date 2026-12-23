<?php

namespace App\Services;

use App\Models\FinancialLedgerEntry;
use App\Models\Order;
use App\Models\User;

class FinancialLedgerService
{
    public function record(
        string $type,
        string $key,
        int $amountCents,
        string $currency,
        ?Order $order = null,
        ?User $actor = null,
        int $commissionCents = 0,
        int $publisherCents = 0,
        array $details = [],
        ?User $publisher = null,
    ): FinancialLedgerEntry {
        return FinancialLedgerEntry::query()->firstOrCreate(
            ['idempotency_key' => $key],
            [
                'order_id' => $order?->id,
                'publisher_id' => $order?->publisher_id ?? $publisher?->id,
                'actor_id' => $actor?->id,
                'entry_type' => $type,
                'amount_cents' => $amountCents,
                'commission_cents' => $commissionCents,
                'publisher_cents' => $publisherCents,
                'currency' => $currency,
                'details' => $details,
            ],
        );
    }
}
