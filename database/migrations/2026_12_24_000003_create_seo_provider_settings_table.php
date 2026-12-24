<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_provider_settings', function (Blueprint $table) {
            $table->unsignedTinyInteger('id')->primary();
            $table->text('ahrefs_api_key')->nullable();
            $table->text('moz_api_token')->nullable();
            $table->text('moz_access_id')->nullable();
            $table->text('moz_secret_key')->nullable();
            $table->string('ahrefs_status', 20)->default('not_configured');
            $table->string('moz_status', 20)->default('not_configured');
            $table->timestamp('ahrefs_last_checked_at')->nullable();
            $table->timestamp('ahrefs_last_success_at')->nullable();
            $table->text('ahrefs_last_error')->nullable();
            $table->timestamp('moz_last_checked_at')->nullable();
            $table->timestamp('moz_last_success_at')->nullable();
            $table->text('moz_last_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_provider_settings');
    }
};
