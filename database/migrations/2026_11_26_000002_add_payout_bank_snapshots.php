<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('publisher_payout_requests', function (Blueprint $table) {
            $table->text('account_holder_name')->nullable();
            $table->string('bank_name')->nullable();
            $table->text('account_number')->nullable();
            $table->string('ifsc_code', 11)->nullable();
            $table->string('account_type', 10)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('publisher_payout_requests', function (Blueprint $table) {
            $table->dropColumn([
                'account_holder_name',
                'bank_name',
                'account_number',
                'ifsc_code',
                'account_type',
            ]);
        });
    }
};
