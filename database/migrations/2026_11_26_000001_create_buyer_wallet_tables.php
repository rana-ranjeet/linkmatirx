<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('gateway_amount_cents')->default(0);
        });
        DB::table('payment_transactions')->update([
            'gateway_amount_cents' => DB::raw('amount_cents'),
        ]);

        Schema::table('payment_settings', function (Blueprint $table) {
            $table->unsignedBigInteger('minimum_wallet_topup_paise')->default(10000);
            $table->unsignedBigInteger('maximum_wallet_topup_paise')->default(10000000);
        });

        Schema::create('buyer_wallets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->char('currency', 3);
            $table->unsignedBigInteger('balance_paise')->default(0);
            $table->unsignedBigInteger('credited_paise')->default(0);
            $table->unsignedBigInteger('spent_paise')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'currency']);
        });

        Schema::create('wallet_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('buyer_wallet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_transaction_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('transaction_id')->unique();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->string('type', 20);
            $table->string('status', 20)->default('pending')->index();
            $table->unsignedBigInteger('amount_paise');
            $table->unsignedBigInteger('opening_balance_paise')->nullable();
            $table->unsignedBigInteger('closing_balance_paise')->nullable();
            $table->string('payment_method', 30)->nullable();
            $table->string('gateway_order_id')->nullable()->unique();
            $table->string('gateway_payment_id')->nullable()->unique();
            $table->string('gateway_refund_id')->nullable()->unique();
            $table->string('description', 255);
            $table->json('metadata')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['buyer_wallet_id', 'type', 'status']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('buyer_wallets');

        Schema::table('payment_settings', function (Blueprint $table) {
            $table->dropColumn(['minimum_wallet_topup_paise', 'maximum_wallet_topup_paise']);
        });

        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropColumn('gateway_amount_cents');
        });
    }
};
