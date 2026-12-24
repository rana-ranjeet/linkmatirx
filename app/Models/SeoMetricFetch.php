<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeoMetricFetch extends Model
{
    protected $fillable = [
        'uuid',
        'domain',
        'requested_by',
        'website_id',
        'status',
        'providers',
        'metrics',
        'errors',
        'requested_at',
        'fetched_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'providers' => 'array',
            'metrics' => 'array',
            'errors' => 'array',
            'requested_at' => 'datetime',
            'fetched_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function clientPayload(): array
    {
        return [
            'id' => $this->uuid,
            'domain' => $this->domain,
            'status' => $this->status,
            'providers' => $this->providers ?? [],
            'metrics' => $this->metrics ?? [],
            'errors' => $this->errors ?? [],
            'fetched_at' => $this->fetched_at?->toIso8601String(),
        ];
    }
}
