<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderArticle extends Model
{
    protected $fillable = [
        'order_id',
        'article_title',
        'article_content',
        'article_file_path',
        'article_file_name',
        'article_file_mime',
        'featured_image_path',
        'target_url',
        'anchor_text',
        'special_instructions',
        'second_target_url',
        'second_anchor_text',
        'keywords',
        'content_guidelines',
        'placement_rules_accepted',
        'published_post_url',
        'old_sentence',
        'new_sentence',
        'status',
        'publisher_feedback',
        'revision_count',
        'submitted_at',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'placement_rules_accepted' => 'boolean',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
