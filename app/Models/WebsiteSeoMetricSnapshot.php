<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteSeoMetricSnapshot extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'website_id',
        'domain',
        'provider',
        'status',
        'metrics',
        'message',
        'analyzed_at',
    ];

    protected function casts(): array
    {
        return [
            'metrics' => 'array',
            'analyzed_at' => 'datetime',
        ];
    }

    public function website(): BelongsTo
    {
        return $this->belongsTo(Website::class);
    }
}
