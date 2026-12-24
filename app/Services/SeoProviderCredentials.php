<?php

namespace App\Services;

use App\Models\SeoProviderSetting;

class SeoProviderCredentials
{
    public function ahrefsApiKey(): ?string
    {
        return $this->firstFilled(
            SeoProviderSetting::query()->find(1)?->ahrefs_api_key,
            config('services.seo.ahrefs.api_key'),
        );
    }

    public function mozCredentials(): array
    {
        $settings = SeoProviderSetting::query()->find(1);

        return [
            'api_token' => $this->firstFilled($settings?->moz_api_token, config('services.seo.moz.api_token')),
            'access_id' => $this->firstFilled($settings?->moz_access_id, config('services.seo.moz.access_id')),
            'secret_key' => $this->firstFilled($settings?->moz_secret_key, config('services.seo.moz.secret_key')),
        ];
    }

    public function isConfigured(string $provider): bool
    {
        return match ($provider) {
            'ahrefs' => $this->ahrefsApiKey() !== null,
            'moz' => ($credentials = $this->mozCredentials())['api_token'] !== null
                || ($credentials['access_id'] !== null && $credentials['secret_key'] !== null),
            default => false,
        };
    }

    private function firstFilled(mixed ...$values): ?string
    {
        foreach ($values as $value) {
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
    }
}
