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
            $table->boolean('guest_post_enabled')->default(true)->after('guest_post_price_cents');
            $table->boolean('link_insertion_enabled')->default(true)->after('link_insertion_price_cents');
        });

        DB::table('websites')
            ->whereNull('guest_post_price_cents')
            ->update(['guest_post_enabled' => false]);
        DB::table('websites')
            ->whereNull('link_insertion_price_cents')
            ->update(['link_insertion_enabled' => false]);

        Schema::table('orders', function (Blueprint $table) {
            $table->string('anchor_text', 255)->nullable()->after('destination_url');
            $table->string('project_name', 255)->nullable()->after('anchor_text');
        });

        Schema::table('order_articles', function (Blueprint $table) {
            $table->string('second_target_url', 2048)->nullable();
            $table->string('second_anchor_text', 255)->nullable();
            $table->text('keywords')->nullable();
            $table->text('content_guidelines')->nullable();
            $table->boolean('placement_rules_accepted')->default(false);
            $table->string('published_post_url', 2048)->nullable();
            $table->text('old_sentence')->nullable();
            $table->text('new_sentence')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('order_articles', function (Blueprint $table) {
            $table->dropColumn([
                'second_target_url',
                'second_anchor_text',
                'keywords',
                'content_guidelines',
                'placement_rules_accepted',
                'published_post_url',
                'old_sentence',
                'new_sentence',
            ]);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['anchor_text', 'project_name']);
        });

        Schema::table('websites', function (Blueprint $table) {
            $table->dropColumn(['guest_post_enabled', 'link_insertion_enabled']);
        });
    }
};
