<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_settings', function (Blueprint $table) {
            $table->string('manual_upi_id')->nullable();
            $table->string('manual_upi_payee_name')->nullable();
            $table->decimal('publisher_allocation_percent', 5, 2)->default(80);
            $table->unsignedSmallInteger('release_delay_hours')->default(48);
        });

        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->decimal('publisher_allocation_percent', 5, 2)->default(80);
            $table->unsignedSmallInteger('release_delay_hours')->default(48);
            $table->string('manual_upi_id')->nullable();
            $table->string('manual_upi_payee_name')->nullable();
        });
        DB::table('payment_transactions')->update([
            'publisher_allocation_percent' => DB::raw('100 - commission_percent'),
        ]);

        Schema::table('orders', function (Blueprint $table) {
            $table->string('work_status', 30)->default('pending');
            $table->timestamp('work_submitted_at')->nullable();
            $table->timestamp('buyer_approved_at')->nullable();
            $table->timestamp('release_at')->nullable()->index();
            $table->string('dispute_status', 20)->default('none')->index();
            $table->text('dispute_reason')->nullable();
            $table->timestamp('dispute_resolved_at')->nullable();
        });

        Schema::table('publisher_payout_requests', function (Blueprint $table) {
            $table->text('upi_id')->nullable();
        });

        Schema::create('manual_payment_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('utr', 64)->unique();
            $table->string('screenshot_path');
            $table->string('status', 20)->default('pending')->index();
            $table->text('rejection_reason')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });

        Schema::create('financial_ledger_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('publisher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('entry_type', 40);
            $table->unsignedBigInteger('amount_cents');
            $table->unsignedBigInteger('commission_cents')->default(0);
            $table->unsignedBigInteger('publisher_cents')->default(0);
            $table->char('currency', 3);
            $table->string('idempotency_key', 120)->unique();
            $table->json('details')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'entry_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_ledger_entries');
        Schema::dropIfExists('manual_payment_submissions');

        Schema::table('publisher_payout_requests', function (Blueprint $table) {
            $table->dropColumn('upi_id');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'work_status',
                'work_submitted_at',
                'buyer_approved_at',
                'release_at',
                'dispute_status',
                'dispute_reason',
                'dispute_resolved_at',
            ]);
        });

        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropColumn([
                'publisher_allocation_percent',
                'release_delay_hours',
                'manual_upi_id',
                'manual_upi_payee_name',
            ]);
        });

        Schema::table('payment_settings', function (Blueprint $table) {
            $table->dropColumn([
                'manual_upi_id',
                'manual_upi_payee_name',
                'publisher_allocation_percent',
                'release_delay_hours',
            ]);
        });
    }
};
