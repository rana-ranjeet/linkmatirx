<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->unsignedBigInteger('article_writing_price_cents')->nullable();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->string('article_option', 30)->nullable();
        });

        Schema::create('order_articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('article_title')->nullable();
            $table->longText('article_content')->nullable();
            $table->string('article_file_path')->nullable();
            $table->string('article_file_name')->nullable();
            $table->string('article_file_mime', 100)->nullable();
            $table->string('featured_image_path')->nullable();
            $table->string('target_url', 2048)->nullable();
            $table->string('anchor_text')->nullable();
            $table->text('special_instructions')->nullable();
            $table->string('status', 30)->default('pending_article')->index();
            $table->text('publisher_feedback')->nullable();
            $table->unsignedInteger('revision_count')->default(0);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_articles');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('article_option');
        });

        Schema::table('websites', function (Blueprint $table) {
            $table->dropColumn('article_writing_price_cents');
        });
    }
};
