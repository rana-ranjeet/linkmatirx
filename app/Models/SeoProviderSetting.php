<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeoProviderSetting extends Model
{
    protected $hidden = [
        'ahrefs_api_key',
        'moz_api_token',
        'moz_access_id',
        'moz_secret_key',
    ];

    protected $fillable = [
        'ahrefs_api_key',
        'moz_api_token',
        'moz_access_id',
        'moz_secret_key',
        'ahrefs_status',
        'moz_status',
        'ahrefs_last_checked_at',
        'ahrefs_last_success_at',
        'ahrefs_last_error',
        'moz_last_checked_at',
        'moz_last_success_at',
        'moz_last_error',
    ];

    protected function casts(): array
    {
        return [
            'ahrefs_api_key' => 'encrypted',
            'moz_api_token' => 'encrypted',
            'moz_access_id' => 'encrypted',
            'moz_secret_key' => 'encrypted',
            'ahrefs_last_checked_at' => 'datetime',
            'ahrefs_last_success_at' => 'datetime',
            'moz_last_checked_at' => 'datetime',
            'moz_last_success_at' => 'datetime',
        ];
    }

    public static function current(): self
    {
        $settings = static::query()->find(1);
        if ($settings !== null) {
            return $settings;
        }

        $settings = new static;
        $settings->id = 1;
        $settings->save();

        return $settings;
    }
}
