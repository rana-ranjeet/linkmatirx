<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publisher_profiles', function (Blueprint $table) {
            $table->text('razorpay_linked_account_id')->nullable();
        });

        Schema::create('payment_settings', function (Blueprint $table) {
            $table->id();
            $table->text('admin_bank_account_holder_name')->nullable();
            $table->text('admin_bank_account_number')->nullable();
            $table->string('admin_bank_name')->nullable();
            $table->string('admin_ifsc_code', 11)->nullable();
            $table->string('razorpay_key_id')->nullable();
            $table->decimal('commission_percent', 5, 2)->default(20.00);
            $table->boolean('automatic_transfers_enabled')->default(false);
            $table->timestamps();
        });

        Schema::create('payment_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('publisher_id')->constrained('users')->cascadeOnDelete();
            $table->string('gateway', 20);
            $table->unsignedBigInteger('amount_cents');
            $table->unsignedBigInteger('commission_cents');
            $table->unsignedBigInteger('publisher_earning_cents');
            $table->decimal('commission_percent', 5, 2);
            $table->char('currency', 3);
            $table->string('status', 20)->default('pending')->index();
            $table->string('gateway_order_id')->nullable()->unique();
            $table->string('gateway_payment_id')->nullable()->unique();
            $table->string('transfer_id')->nullable()->unique();
            $table->text('failure_reason')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['publisher_id', 'status', 'currency']);
        });

        Schema::create('publisher_earnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_transaction_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('publisher_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('gross_amount_cents');
            $table->unsignedBigInteger('commission_cents');
            $table->unsignedBigInteger('payable_cents');
            $table->char('currency', 3);
            $table->string('status', 20)->default('pending')->index();
            $table->timestamp('available_at')->nullable();
            $table->timestamp('transferred_at')->nullable();
            $table->timestamps();

            $table->index(['publisher_id', 'currency', 'status']);
        });

        Schema::create('publisher_payout_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publisher_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('request_token')->unique();
            $table->unsignedBigInteger('amount_cents');
            $table->char('currency', 3);
            $table->string('status', 20)->default('pending')->index();
            $table->text('review_reason')->nullable();
            $table->string('payout_reference')->nullable()->unique();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['publisher_id', 'status', 'currency']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publisher_payout_requests');
        Schema::dropIfExists('publisher_earnings');
        Schema::dropIfExists('payment_transactions');
        Schema::dropIfExists('payment_settings');

        Schema::table('publisher_profiles', function (Blueprint $table) {
            $table->dropColumn('razorpay_linked_account_id');
        });
    }
};
