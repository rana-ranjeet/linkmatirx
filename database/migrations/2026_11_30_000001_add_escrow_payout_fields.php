<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payment_status', 20)->default('pending')->index();
            $table->string('order_status', 20)->default('pending')->index();
            $table->string('payout_status', 20)->default('not_due')->index();
            $table->uuid('transaction_id')->nullable()->unique();
            $table->unsignedBigInteger('publisher_amount_cents')->nullable();
            $table->unsignedBigInteger('platform_commission_cents')->nullable();
            $table->string('payout_transaction_id')->nullable()->unique();
            $table->timestamp('payout_completed_at')->nullable();
            $table->string('refund_transaction_id')->nullable()->unique();
            $table->uuid('refund_request_id')->nullable()->unique();
            $table->string('refund_status', 20)->default('none')->index();
        });

        Schema::table('publisher_profiles', function (Blueprint $table) {
            $table->text('payout_upi_id')->nullable();
            $table->timestamp('payout_account_verified_at')->nullable();
        });

        Schema::create('payout_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('publisher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('idempotency_key')->unique();
            $table->text('provider_account_id')->nullable();
            $table->string('provider_transfer_id')->nullable()->unique();
            $table->unsignedBigInteger('amount_cents');
            $table->unsignedBigInteger('commission_cents');
            $table->char('currency', 3);
            $table->string('status', 20)->default('processing')->index();
            $table->text('failure_reason')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });

        Schema::create('order_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('event', 50);
            $table->json('details')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'created_at']);
        });

        foreach (DB::table('payment_transactions as transactions')
            ->join('orders', 'orders.id', '=', 'transactions.order_id')
            ->leftJoin('publisher_earnings as earnings', 'earnings.payment_transaction_id', '=', 'transactions.id')
            ->select([
                'orders.id as order_id',
                'orders.status as existing_order_status',
                'transactions.status as payment_status',
                'transactions.transfer_id',
                'transactions.publisher_earning_cents',
                'transactions.commission_cents',
                'earnings.status as earning_status',
                'earnings.transferred_at',
            ])
            ->cursor() as $payment) {
            $paid = $payment->payment_status === 'successful';
            $payoutPaid = $paid
                && $payment->earning_status === 'transferred'
                && filled($payment->transfer_id);

            DB::table('orders')->where('id', $payment->order_id)->update([
                'payment_status' => $paid ? 'paid' : $payment->payment_status,
                'order_status' => $payoutPaid ? 'accepted' : 'pending',
                'payout_status' => $paid
                    ? ($payoutPaid ? 'paid' : (filled($payment->transfer_id) ? 'processing' : 'pending'))
                    : 'not_due',
                'transaction_id' => $paid ? (string) Str::uuid() : null,
                'publisher_amount_cents' => $payment->publisher_earning_cents,
                'platform_commission_cents' => $payment->commission_cents,
                'payout_transaction_id' => $payoutPaid ? $payment->transfer_id : null,
                'payout_completed_at' => $payoutPaid ? $payment->transferred_at : null,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_histories');
        Schema::dropIfExists('payout_histories');

        Schema::table('publisher_profiles', function (Blueprint $table) {
            $table->dropColumn(['payout_upi_id', 'payout_account_verified_at']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['transaction_id']);
            $table->dropUnique(['payout_transaction_id']);
            $table->dropUnique(['refund_transaction_id']);
            $table->dropUnique(['refund_request_id']);
            $table->dropColumn([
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
            ]);
        });
    }
};
