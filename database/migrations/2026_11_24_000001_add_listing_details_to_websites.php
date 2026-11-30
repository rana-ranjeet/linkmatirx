<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->string('custom_category', 100)->nullable();
            $table->string('custom_language', 100)->nullable();
            $table->json('accepted_categories')->nullable();
            $table->unsignedTinyInteger('spam_score')->nullable();
            $table->string('link_type', 20)->nullable();
            $table->unsignedTinyInteger('max_links')->nullable();
            $table->unsignedSmallInteger('min_word_count')->nullable();
            $table->unsignedSmallInteger('delivery_days')->nullable();
            $table->boolean('is_sponsored')->default(false);
            $table->boolean('writes_content')->default(false);
            $table->boolean('writing_included_in_guest_post_price')->default(false);
            $table->json('grey_niche_pricing')->nullable();
            $table->json('sample_post_urls')->nullable();
            $table->text('special_requirements')->nullable();
        });

        DB::table('websites')
            ->whereNotNull('article_writing_price_cents')
            ->update([
                'writes_content' => true,
                'writing_included_in_guest_post_price' => DB::raw('article_writing_price_cents = 0'),
            ]);
    }

    public function down(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->dropColumn([
                'custom_category',
                'custom_language',
                'accepted_categories',
                'spam_score',
                'link_type',
                'max_links',
                'min_word_count',
                'delivery_days',
                'is_sponsored',
                'writes_content',
                'writing_included_in_guest_post_price',
                'grey_niche_pricing',
                'sample_post_urls',
                'special_requirements',
            ]);
        });
    }
};
