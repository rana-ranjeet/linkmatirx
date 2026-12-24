<?php

namespace App\Services;

class WebsiteDomainNormalizer
{
    public function normalize(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $input = trim($value);
        if ($input === '' || preg_match('/[\s\x00-\x1f]/', $input)) {
            return null;
        }

        $url = preg_match('/^https?:\/\//i', $input) ? $input : 'https://'.$input;
        $parts = parse_url($url);
        if (
            $parts === false
            || ! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https'], true)
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['port'])
            || ! in_array($parts['path'] ?? '', ['', '/'], true)
            || isset($parts['query'])
            || isset($parts['fragment'])
        ) {
            return null;
        }

        $domain = strtolower(rtrim($parts['host'] ?? '', '.'));
        if ($domain === '' || filter_var($domain, FILTER_VALIDATE_IP)) {
            return null;
        }

        if (function_exists('idn_to_ascii') && preg_match('/[^\x20-\x7e]/', $domain)) {
            $domain = idn_to_ascii($domain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46) ?: '';
        }

        if (
            strlen($domain) > 253
            || ! preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/i', $domain)
        ) {
            return null;
        }

        return $domain;
    }
}
