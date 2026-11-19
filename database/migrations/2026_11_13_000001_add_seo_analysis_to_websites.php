
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('websites', function (Blueprint $table) {
            if (!Schema::hasColumn('websites', 'seo_metrics')) {
                $table->json('seo_metrics')->nullable();
            }

            if (!Schema::hasColumn('websites', 'seo_analysis_status')) {
                $table->string('seo_analysis_status', 20)
                    ->default('pending')
                    ->index();
            }

            if (!Schema::hasColumn('websites', 'seo_analyzed_at')) {
                $table->timestamp('seo_analyzed_at')->nullable();
            }
        });

        if (!Schema::hasTable('website_seo_metric_snapshots')) {
            Schema::create('website_seo_metric_snapshots', function (Blueprint $table) {
                $table->id();
                $table->foreignId('website_id')->constrained()->cascadeOnDelete();
                $table->string('domain', 253);
                $table->string('provider', 30);
                $table->string('status', 20);
                $table->json('metrics');
                $table->text('message')->nullable();
                $table->timestamp('analyzed_at')->index();

                $table->index(
                    ['website_id', 'provider', 'analyzed_at'],
                    'seo_metric_lookup_idx'
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('website_seo_metric_snapshots');

        Schema::table('websites', function (Blueprint $table) {
            foreach ([
                'seo_metrics',
                'seo_analysis_status',
                'seo_analyzed_at'
            ] as $column) {
                if (Schema::hasColumn('websites', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
