<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Website extends Model
{
    protected $hidden = [
        'verification_token',
    ];

    protected $fillable = [
        'publisher_id',
        'category_id',
        'custom_category',
        'domain',
        'description',
        'country_code',
        'language_code',
        'custom_language',
        'status',
        'is_active',
        'accepted_categories',
        'guest_post_price_cents',
        'guest_post_enabled',
        'link_insertion_price_cents',
        'link_insertion_enabled',
        'article_writing_price_cents',
        'writes_content',
        'writing_included_in_guest_post_price',
        'grey_niche_pricing',
        'sample_post_urls',
        'special_requirements',
        'currency',
        'seo_metrics',
        'seo_metric_sources',
        'seo_analysis_status',
        'seo_analyzed_at',
        'domain_rating',
        'domain_authority',
        'page_authority',
        'url_rating',
        'spam_score',
        'monthly_visitors',
        'organic_traffic',
        'backlinks',
        'organic_keywords',
        'top_countries',
        'link_type',
        'max_links',
        'min_word_count',
        'delivery_days',
        'is_sponsored',
        'referring_domains',
        'metrics_provider',
        'metrics_updated_at',
        'reviewed_by',
        'reviewed_at',
        'moderation_note',
        'verification_status',
        'verified_at',
        'last_verification_attempt_at',
        'verification_override_by',
        'verification_override_at',
        'verification_override_reason',
    ];

    protected static function booted(): void
    {
        static::creating(function (Website $website) {
            $website->verification_token = bin2hex(random_bytes(32));
        });
    }

    protected function casts(): array
    {
        return [
            'metrics_updated_at' => 'datetime',
            'seo_metrics' => 'array',
            'seo_metric_sources' => 'array',
            'top_countries' => 'array',
            'accepted_categories' => 'array',
            'grey_niche_pricing' => 'array',
            'sample_post_urls' => 'array',
            'writes_content' => 'boolean',
            'writing_included_in_guest_post_price' => 'boolean',
            'guest_post_enabled' => 'boolean',
            'link_insertion_enabled' => 'boolean',
            'is_sponsored' => 'boolean',
            'seo_analyzed_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'verified_at' => 'datetime',
            'last_verification_attempt_at' => 'datetime',
            'verification_override_at' => 'datetime',
        ];
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved')
            ->where('is_active', true)
            ->where(function (Builder $query) {
                $query->where('verification_status', 'verified')
                    ->orWhereNotNull('verification_override_at');
            });
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'publisher_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(WebsiteCategory::class, 'category_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function verificationOverrider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verification_override_by');
    }

    public function favoritedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'website_favorites', 'website_id', 'advertiser_id')
            ->withTimestamps();
    }

    public function seoMetricSnapshots(): HasMany
    {
        return $this->hasMany(WebsiteSeoMetricSnapshot::class);
    }
}
