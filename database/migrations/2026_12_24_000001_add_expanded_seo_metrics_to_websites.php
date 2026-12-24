<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->unsignedTinyInteger('page_authority')->nullable();
            $table->unsignedTinyInteger('url_rating')->nullable();
            $table->unsignedBigInteger('backlinks')->nullable();
            $table->unsignedInteger('organic_keywords')->nullable();
            $table->json('top_countries')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            $table->dropColumn([
                'page_authority',
                'url_rating',
                'backlinks',
                'organic_keywords',
                'top_countries',
            ]);
        });
    }
};
