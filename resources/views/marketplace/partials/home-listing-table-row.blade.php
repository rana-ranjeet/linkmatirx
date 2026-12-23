@php
    $seoMetrics = $website->seo_metrics ?? [];
    $authorityScore = data_get($seoMetrics, 'semrush.metrics.authority_score');
    $domainAuthority = $website->domain_authority ?? data_get($seoMetrics, 'moz.metrics.domain_authority');
    $pageAuthority = data_get($seoMetrics, 'moz.metrics.page_authority');
    $spamScore = $website->spam_score ?? data_get($seoMetrics, 'moz.metrics.spam_score');
    $domainRating = $website->domain_rating ?? data_get($seoMetrics, 'ahrefs.metrics.domain_rating');
    $urlRating = data_get($seoMetrics, 'ahrefs.metrics.url_rating');
    $ahrefsTraffic = $website->organic_traffic;
    $semrushTraffic = data_get($seoMetrics, 'semrush.metrics.organic_traffic');
    $countryRows = data_get($seoMetrics, 'similarweb.metrics.country_wise_traffic', []);
    $countryRows = is_array($countryRows) ? collect($countryRows)->filter(fn ($row) => is_array($row)) : collect();
    $countryTotalVisits = $countryRows->sum(fn (array $row) => (float) (
        data_get($row, 'visits') ?? data_get($row, 'total_visits') ?? data_get($row, 'traffic') ?? 0
    ));
    $countryNames = [
        'india' => 'IN', 'united states' => 'US', 'united states of america' => 'US',
        'usa' => 'US', 'united kingdom' => 'GB', 'uk' => 'GB', 'canada' => 'CA',
        'australia' => 'AU', 'germany' => 'DE', 'france' => 'FR', 'spain' => 'ES',
        'italy' => 'IT', 'japan' => 'JP', 'brazil' => 'BR', 'netherlands' => 'NL',
        'singapore' => 'SG',
    ];
    $countryTraffic = $countryRows->map(function (array $row) use ($countryNames, $countryTotalVisits) {
        $name = trim((string) (
            data_get($row, 'country_code')
            ?? data_get($row, 'countryCode')
            ?? data_get($row, 'country_iso')
            ?? data_get($row, 'country')
            ?? data_get($row, 'country_name')
            ?? ''
        ));
        $code = strtoupper($name);
        if (! preg_match('/^[A-Z]{2}$/', $code)) {
            $code = $countryNames[strtolower($name)] ?? '';
        }

        $share = data_get($row, 'share')
            ?? data_get($row, 'traffic_share')
            ?? data_get($row, 'share_of_visits')
            ?? data_get($row, 'visits_share');
        $visits = data_get($row, 'visits') ?? data_get($row, 'total_visits') ?? data_get($row, 'traffic');
        if ($share === null && $countryTotalVisits > 0 && is_numeric($visits)) {
            $share = ((float) $visits / $countryTotalVisits) * 100;
        }

        $hasPercent = is_string($share) && str_ends_with(trim($share), '%');
        if (is_string($share)) {
            $share = (float) rtrim(trim($share), '%');
        }
        if (! $hasPercent && is_numeric($share) && $share > 0 && $share <= 1) {
            $share *= 100;
        }

        return [
            'code' => $code,
            'share' => $code !== '' && is_numeric($share) ? number_format((float) $share, 0).'%' : null,
        ];
    })->filter(fn (array $country) => $country['share'] !== null)->take(3);
    $languageNames = [
        'ar' => 'Arabic', 'de' => 'German', 'en' => 'English', 'es' => 'Spanish',
        'fr' => 'French', 'hi' => 'Hindi', 'it' => 'Italian', 'ja' => 'Japanese',
        'nl' => 'Dutch', 'pt' => 'Portuguese', 'ru' => 'Russian', 'zh' => 'Chinese',
    ];
    $language = $website->language_code
        ? ($languageNames[strtolower($website->language_code)] ?? $website->custom_language ?? strtoupper($website->language_code))
        : ($website->custom_language ?: 'Language not set');
    $linkType = match ($website->link_type) {
        'dofollow' => 'do-follow',
        'nofollow' => 'no-follow',
        'both' => 'both',
        default => null,
    };
    $listingPrice = $website->guest_post_enabled && $website->guest_post_price_cents !== null
        ? $website->guest_post_price_cents
        : ($website->link_insertion_enabled && $website->link_insertion_price_cents !== null
            ? $website->link_insertion_price_cents
            : null);
@endphp
<tr>
    <td class="home-listing-identity">
        <a class="home-listing-domain" href="{{ route('marketplace.show', $website) }}">{{ $website->domain }}</a>
        <span class="home-listing-category">{{ $website->category?->name ?? $website->custom_category ?? 'Uncategorized' }}</span>
        <div class="home-listing-meta">
            <a class="home-listing-rules" href="{{ route('marketplace.show', $website) }}">View Rules <span aria-hidden="true">⌄</span></a>
            <span class="home-listing-language"><span aria-hidden="true">🌐</span> {{ $language }}</span>
        </div>
    </td>
    @foreach ([
        ['value' => $domainAuthority, 'class' => 'home-listing-score-moz'],
        ['value' => $pageAuthority, 'class' => 'home-listing-score-moz'],
        ['value' => $spamScore, 'class' => 'home-listing-score-spam'],
        ['value' => $domainRating, 'class' => 'home-listing-score-ahrefs'],
        ['value' => $urlRating, 'class' => 'home-listing-score-ahrefs'],
    ] as $score)
        <td class="home-listing-score-cell">
            @if (is_numeric($score['value']))
                @php($scoreValue = max(0, min(100, (float) $score['value'])))
                <span class="home-listing-score {{ $score['class'] }}" style="--score: {{ $scoreValue }}%" aria-label="{{ number_format($scoreValue, 0) }} out of 100">
                    <span>{{ number_format((float) $score['value'], 0) }}</span>
                </span>
            @else
                <span class="home-listing-unavailable">—</span>
            @endif
        </td>
    @endforeach
    <td class="home-listing-traffic"><strong>{{ is_numeric($ahrefsTraffic) ? number_format((float) $ahrefsTraffic) : '—' }}</strong></td>
    <td class="home-listing-country-cell">
        @forelse ($countryTraffic as $country)
            @php($flag = mb_chr(127397 + ord($country['code'][0])).mb_chr(127397 + ord($country['code'][1])))
            <span class="home-listing-country"><span aria-hidden="true">{{ $flag }}</span> {{ $country['share'] }}</span>
        @empty
            <span class="home-listing-unavailable">Not available</span>
        @endforelse
    </td>
    <td class="home-listing-link-type">
        <span>{{ $linkType ? ($website->max_links ? $website->max_links.' ' : '').$linkType : 'Not specified' }}</span>
        @if ($website->delivery_days)
            <span class="home-listing-delivery">{{ $website->delivery_days }} Days</span>
        @endif
    </td>
    <td class="home-listing-accepted">
        @foreach ((array) ($website->accepted_categories ?? []) as $category)
            @if (is_string($category))
                <span class="home-listing-content-badge">{{ str($category)->replace('_', ' ')->headline() }}</span>
            @endif
        @endforeach
        @if (empty($website->accepted_categories))
            <span class="home-listing-content-badge">General</span>
        @endif
    </td>
    <td class="home-listing-price">
        @if ($listingPrice !== null)
            <strong>{{ str_replace(' ', '', $website->currency) }}{{ number_format($listingPrice / 100, 0) }}</strong>
        @else
            <span class="home-listing-unavailable">—</span>
        @endif
    </td>
    <td class="home-listing-actions">
        <a class="home-listing-button" href="{{ route('marketplace.show', $website) }}#checkout-service">Buy Now</a>
    </td>
</tr>
