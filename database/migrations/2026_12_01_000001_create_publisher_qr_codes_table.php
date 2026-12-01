<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('publisher_qr_codes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('publisher_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('image_path');
            $table->string('status')->default('pending');
            $table->boolean('is_active')->default(true);
            $table->text('moderation_note')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('publisher_qr_codes');
    }
};
