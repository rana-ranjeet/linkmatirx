@extends('layouts.site')

@php
    $isEditing = $website->exists;
    $formRoutePrefix = $formRoutePrefix ?? 'publisher.websites';
    $seoProviders = [
        'semrush' => ['name' => 'SEMrush', 'metrics' => ['authority_score' => 'Authority Score', 'organic_traffic' => 'Organic Traffic', 'paid_traffic' => 'Paid Traffic', 'organic_keywords' => 'Organic Keywords', 'backlinks' => 'Backlinks']],
        'ahrefs' => ['name' => 'Ahrefs', 'metrics' => ['domain_rating' => 'Domain Rating (DR)', 'url_rating' => 'URL Rating (UR)', 'organic_traffic' => 'Organic Traffic', 'organic_keywords' => 'Organic Keywords', 'referring_domains' => 'Referring Domains', 'total_backlinks' => 'Total Backlinks', 'new_backlinks' => 'New Backlinks', 'lost_backlinks' => 'Lost Backlinks', 'top_countries' => 'Top Countries']],
        'similarweb' => ['name' => 'Similarweb', 'metrics' => ['monthly_visits' => 'Monthly Visits', 'total_website_traffic' => 'Total Website Traffic', 'bounce_rate' => 'Bounce Rate', 'pages_per_visit' => 'Pages Per Visit', 'average_visit_duration' => 'Average Visit Duration', 'traffic_sources' => 'Traffic Sources', 'country_wise_traffic' => 'Country-wise Traffic']],
        'moz' => ['name' => 'Moz', 'metrics' => ['domain_authority' => 'Domain Authority (DA)', 'page_authority' => 'Page Authority (PA)', 'spam_score' => 'Spam Score', 'linking_root_domains' => 'Linking Root Domains']],
        'majestic' => ['name' => 'Majestic', 'metrics' => ['trust_flow' => 'Trust Flow (TF)', 'citation_flow' => 'Citation Flow (CF)', 'topical_trust_flow' => 'Topical Trust Flow', 'external_backlinks' => 'External Backlinks', 'referring_domains' => 'Referring Domains']],
    ];
    $seoData = $website->seo_metrics ?? [];
    $initialCountries = data_get($seoData, 'ahrefs.metrics.top_countries', []);
    $seoFieldSources = [
        'domain_authority' => 'Moz',
        'page_authority' => 'Moz',
        'domain_rating' => 'Ahrefs',
        'url_rating' => 'Ahrefs',
        'spam_score' => 'Moz',
        'organic_traffic' => 'Ahrefs',
        'backlinks' => 'Ahrefs',
        'referring_domains' => 'Ahrefs',
        'organic_keywords' => 'Ahrefs',
    ];
    $coreSeoMetrics = [
        'DR' => $seoData['ahrefs']['metrics']['domain_rating'] ?? null,
        'DA' => $seoData['moz']['metrics']['domain_authority'] ?? null,
        'TF' => $seoData['majestic']['metrics']['trust_flow'] ?? null,
        'CF' => $seoData['majestic']['metrics']['citation_flow'] ?? null,
        'Authority Score' => $seoData['semrush']['metrics']['authority_score'] ?? null,
        'Monthly Traffic' => $seoData['similarweb']['metrics']['monthly_visits'] ?? null,
    ];
    $languageOptions = ['en' => 'English', 'es' => 'Spanish', 'fr' => 'French', 'de' => 'German', 'it' => 'Italian', 'pt' => 'Portuguese', 'hi' => 'Hindi', 'ar' => 'Arabic', 'ja' => 'Japanese', 'zh' => 'Chinese', 'nl' => 'Dutch', 'ru' => 'Russian'];
    $greyNicheOptions = ['gaming' => 'gaming / Betting', 'cbd' => 'CBD', 'forex' => 'Forex', 'crypto' => 'Crypto', 'loan' => 'Loan', 'dating' => 'Dating / Escort'];
    $savedGreyPricing = old('grey_niches', collect($website->grey_niche_pricing ?? [])->map(fn ($niche) => [
        'enabled' => $niche['enabled'] ?? false,
        'price' => isset($niche['price_cents']) ? number_format($niche['price_cents'] / 100, 2, '.', '') : '',
    ])->all());
    if (! is_array($savedGreyPricing)) {
        $savedGreyPricing = [];
    }
    $savedGreyPricing = array_filter($savedGreyPricing, 'is_array');
    $savedSampleUrls = old('sample_post_urls', $website->sample_post_urls ?? ['']);
    if (! is_array($savedSampleUrls)) {
        $savedSampleUrls = [''];
    }
    $savedSampleUrls = array_values(array_filter($savedSampleUrls, 'is_string'));
    if ($savedSampleUrls === []) {
        $savedSampleUrls = [''];
    }
@endphp

@section('title', $isEditing ? 'Edit website' : 'Add a website')

@section('content')
    <section class="page-hero">
        <div class="container">
            <a class="back-link" href="{{ route($formRoutePrefix.'.index') }}">&larr; Your websites</a>
            <p class="eyebrow mt-3">Publisher workspace</p>
            <h1>{{ $isEditing ? 'Edit website listing' : 'Add a website' }}</h1>
            <p>Build a complete, accurate listing for buyers. SEO analysis is optional; the metrics you enter below are saved with your listing.</p>
        </div>
    </section>
    <section class="section-space">
        <div class="container form-page website-listing-page">
            @if ($isEditing && $website->status === 'approved')
                <div class="alert alert-info">Submitting changes to an approved listing will return it to review before it is public again.</div>
            @endif
            <form method="POST" action="{{ $formAction }}" class="form-panel listing-form">
                @csrf
                @if ($formMethod === 'PUT') @method('PUT') @endif
                @if ($isEditing)<input type="hidden" name="existing_website_id" value="{{ $website->id }}">@endif
                <section class="listing-section" aria-labelledby="listing-info-heading">
                    <div class="listing-section-heading"><span>01</span><div><h2 id="listing-info-heading">Website Information</h2><p>Tell buyers what your publication covers.</p></div></div>
                    <div class="listing-grid">
                        <div class="listing-field listing-field-wide">
                            <label class="form-label" for="domain">Website URL</label>
                            <input class="form-control" id="domain" name="domain" type="text" value="{{ old('domain', $website->domain) }}" placeholder="https://example.com" required autocomplete="url">
                            <small class="form-hint">A homepage URL or domain is fine; page paths are not accepted.</small>
                            @error('domain')<p class="field-error">{{ $message }}</p>@enderror
                            @unless ($isEditing)
                                <div class="mt-2">
                                    <button class="btn btn-outline-primary" type="button" data-check-fetch data-check-url="{{ route('publisher.websites.seo.check') }}" data-status-url-template="{{ route('publisher.websites.seo.status', '__FETCH_UUID__') }}"><span data-fetch-label>Check &amp; Fetch Metrics</span><span class="verification-spinner" data-fetch-spinner hidden aria-hidden="true"></span></button>
                                    <p class="form-hint mt-2" data-seo-fetch-status role="status" aria-live="polite">Enter a website URL to check whether it is listed and fetch available Moz and Ahrefs metrics.</p>
                                </div>
                            @endunless
                        </div>
                        <div class="listing-field">
                            <label class="form-label" for="category_id">Website Category</label>
                            <select class="form-select" id="category_id" name="category_id">
                                <option value="">Select a category</option>
                                @foreach ($categories as $category)
                                    <option value="{{ $category->id }}" @selected((string) old('category_id', $website->category_id) === (string) $category->id)>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('category_id')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="listing-field">
                            <label class="form-label" for="language_code">Article Language</label>
                            <select class="form-select" id="language_code" name="language_code">
                                <option value="">Select a language</option>
                                @foreach ($languageOptions as $code => $language)
                                    <option value="{{ $code }}" @selected(old('language_code', $website->language_code) === $code)>{{ $language }}</option>
                                @endforeach
                                @if ($website->language_code && ! array_key_exists($website->language_code, $languageOptions))
                                    <option value="{{ $website->language_code }}" @selected(old('language_code', $website->language_code) === $website->language_code)>Other ({{ $website->language_code }})</option>
                                @endif
                            </select>
                            @error('language_code')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="listing-field listing-field-wide">
                            <label class="form-label" for="description">Website notes / description</label>
                            <textarea class="form-control" id="description" name="description" rows="3" maxlength="10000" placeholder="Describe your publication and its audience.">{{ old('description', $website->description) }}</textarea>
                            @error('description')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </section>

                <section class="listing-section" aria-labelledby="listing-seo-heading">
                    <div class="listing-section-heading"><span>02</span><div><h2 id="listing-seo-heading">SEO Metrics</h2><p>Fetch available provider metrics automatically or edit them manually.</p></div></div>
                    <div class="listing-grid">
                        @foreach ([
                            'domain_authority' => ['Domain Authority (DA)', $website->domain_authority, 100],
                            'page_authority' => ['Page Authority (PA)', $website->page_authority, 100],
                            'domain_rating' => ['Domain Rating (DR)', $website->domain_rating, 100],
                            'url_rating' => ['URL Rating (UR)', $website->url_rating, 100],
                            'spam_score' => ['Spam Score', $website->spam_score, 100],
                            'organic_traffic' => ['Organic Traffic', $website->organic_traffic, 4294967295],
                            'backlinks' => ['Backlinks', $website->backlinks, 9223372036854775807],
                            'referring_domains' => ['Referring Domains', $website->referring_domains, 4294967295],
                            'organic_keywords' => ['Organic Keywords', $website->organic_keywords, 4294967295],
                        ] as $metric => [$label, $savedValue, $max])
                            <div class="listing-field">
                                <label class="form-label" for="{{ $metric }}">{{ $label }}</label>
                                <input class="form-control" id="{{ $metric }}" name="{{ $metric }}" type="number" min="0" max="{{ $max }}" step="1" value="{{ old($metric, $savedValue) }}" data-seo-input="{{ $metric }}">
                                @php($sourceProvider = $seoFieldSources[$metric])
                                @php($hasFetchedSource = data_get($website->seo_metric_sources, $metric) === 'api')
                                <small class="form-hint" data-seo-source="{{ $metric }}">{{ $hasFetchedSource ? 'Source: '.$sourceProvider.' · fetched '.($website->metrics_updated_at?->format('Y-m-d H:i T') ?? 'date unavailable') : ($savedValue !== null ? 'Manual value' : 'No provider value fetched yet') }}</small>
                                @error($metric)<p class="field-error">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                        <div class="listing-field"><label class="form-label" for="monthly_visitors">Monthly visitors <span class="optional-label">optional</span></label><input class="form-control" id="monthly_visitors" name="monthly_visitors" type="number" min="0" max="4294967295" step="1" value="{{ old('monthly_visitors', $website->monthly_visitors) }}">@error('monthly_visitors')<p class="field-error">{{ $message }}</p>@enderror</div>
                        <div class="listing-field listing-field-wide"><strong>Ahrefs top countries</strong><p class="form-hint mb-0" data-top-countries>{{ $initialCountries !== [] ? json_encode($initialCountries, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : 'Not fetched yet' }}</p><small class="form-hint" data-top-countries-source>{{ data_get($website->seo_metric_sources, 'top_countries') === 'api' ? 'Source: Ahrefs · fetched '.($website->metrics_updated_at?->format('Y-m-d H:i T') ?? 'date unavailable') : '' }}</small></div>
                    </div>
                </section>

                <section class="listing-section" aria-labelledby="listing-requirements-heading">
                    <div class="listing-section-heading"><span>03</span><div><h2 id="listing-requirements-heading">Publishing Requirements</h2><p>Set clear expectations for each placement.</p></div></div>
                    <div class="listing-grid">
                        <div class="listing-field"><label class="form-label" for="link_type">Link Type</label><select class="form-select" id="link_type" name="link_type"><option value="">Select link type</option>@foreach (['dofollow' => 'DoFollow', 'nofollow' => 'NoFollow', 'both' => 'Both'] as $value => $label)<option value="{{ $value }}" @selected(old('link_type', $website->link_type) === $value)>{{ $label }}</option>@endforeach</select>@error('link_type')<p class="field-error">{{ $message }}</p>@enderror</div>
                        <div class="listing-field"><label class="form-label" for="max_links">Maximum Links</label><input class="form-control" id="max_links" name="max_links" type="number" min="1" max="100" step="1" value="{{ old('max_links', $website->max_links) }}">@error('max_links')<p class="field-error">{{ $message }}</p>@enderror</div>
                        <div class="listing-field"><label class="form-label" for="min_word_count">Minimum Word Count</label><input class="form-control" id="min_word_count" name="min_word_count" type="number" min="1" max="50000" step="1" value="{{ old('min_word_count', $website->min_word_count) }}">@error('min_word_count')<p class="field-error">{{ $message }}</p>@enderror</div>
                        <div class="listing-field"><label class="form-label" for="delivery_days">Delivery Time (days)</label><input class="form-control" id="delivery_days" name="delivery_days" type="number" min="1" max="365" step="1" value="{{ old('delivery_days', $website->delivery_days) }}">@error('delivery_days')<p class="field-error">{{ $message }}</p>@enderror</div>
                        <div class="listing-field"><label class="form-label" for="is_sponsored">Marked as Sponsored</label><select class="form-select" id="is_sponsored" name="is_sponsored"><option value="0" @selected(!old('is_sponsored', $website->is_sponsored))>No</option><option value="1" @selected((bool) old('is_sponsored', $website->is_sponsored))>Yes</option></select>@error('is_sponsored')<p class="field-error">{{ $message }}</p>@enderror</div>
                    </div>
                </section>

                <section class="listing-section" aria-labelledby="listing-writing-heading">
                    <div class="listing-section-heading"><span>04</span><div><h2 id="listing-writing-heading">Content &amp; Article Writing</h2><p>Let buyers know whether you can provide the article.</p></div></div>
                    <input type="hidden" name="writes_content" value="0" data-writing-fallback>
                    <div class="listing-field listing-writing-choice">
                        <span class="form-label">Do you write content / articles?</span>
                        <label class="listing-radio"><input type="radio" name="writes_content" value="1" @checked((bool) old('writes_content', $website->writes_content))> Yes, I write content.</label>
                        <label class="listing-radio"><input type="radio" name="writes_content" value="0" @checked(!(bool) old('writes_content', $website->writes_content))> No, client provides content.</label>
                    </div>
                    <div class="listing-writing-details" data-writing-details>
                        <div class="listing-field"><label class="form-label" for="article_writing_price">Content Writing Price</label><div class="usd-field"><span>USD</span><input class="form-control" id="article_writing_price" name="article_writing_price" type="number" min="0.01" max="1000000" step="0.01" value="{{ old('article_writing_price', $website->article_writing_price_cents !== null ? number_format($website->article_writing_price_cents / 100, 2, '.', '') : '') }}" data-writing-price></div><small class="form-hint">Only charged as an add-on when writing is not included in the guest post price.</small>@error('article_writing_price')<p class="field-error">{{ $message }}</p>@enderror</div>
                        <div class="listing-toggle-card"><div><strong>Writing Included in Guest Post Price</strong><small>Prevents an extra content-writing charge at checkout.</small></div><label class="listing-switch"><input type="hidden" name="writing_included_in_guest_post_price" value="0"><input type="checkbox" name="writing_included_in_guest_post_price" value="1" @checked((bool) old('writing_included_in_guest_post_price', $website->writing_included_in_guest_post_price))><span></span></label></div>
                    </div>
                    @error('writes_content')<p class="field-error">{{ $message }}</p>@enderror
                </section>

                <section class="listing-section" aria-labelledby="listing-pricing-heading">
                    <div class="listing-section-heading"><span>05</span><div><h2 id="listing-pricing-heading">Guest Post &amp; Link Insertion Pricing</h2><p>Your standard pricing is stored in USD cents for reliable checkout totals.</p></div></div>
                    <div class="listing-grid">
                        <div class="listing-field">
                            <div class="listing-toggle-card"><div><strong>Accept Guest Posts</strong><small>Show Guest Post as an available service.</small></div><label class="listing-switch"><input type="hidden" name="guest_post_enabled" value="0"><input type="checkbox" name="guest_post_enabled" value="1" @checked((bool) old('guest_post_enabled', $website->guest_post_enabled ?? $website->guest_post_price_cents !== null))><span></span></label></div>
                            <label class="form-label mt-3" for="guest_post_price">General Guest Post Price</label><div class="usd-field"><span>USD</span><input class="form-control" id="guest_post_price" name="guest_post_price" type="number" min="0.01" max="1000000" step="0.01" value="{{ old('guest_post_price', $website->guest_post_price_cents !== null ? number_format($website->guest_post_price_cents / 100, 2, '.', '') : '') }}"></div>@error('guest_post_price')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div class="listing-field">
                            <div class="listing-toggle-card"><div><strong>Accept Link Insertions</strong><small>Show Link Insertion as an available service.</small></div><label class="listing-switch"><input type="hidden" name="link_insertion_enabled" value="0"><input type="checkbox" name="link_insertion_enabled" value="1" @checked((bool) old('link_insertion_enabled', $website->link_insertion_enabled ?? $website->link_insertion_price_cents !== null))><span></span></label></div>
                            <label class="form-label mt-3" for="link_insertion_price">Link Insertion Price</label><div class="usd-field"><span>USD</span><input class="form-control" id="link_insertion_price" name="link_insertion_price" type="number" min="0.01" max="1000000" step="0.01" value="{{ old('link_insertion_price', $website->link_insertion_price_cents !== null ? number_format($website->link_insertion_price_cents / 100, 2, '.', '') : '') }}"></div>@error('link_insertion_price')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                    @if ($errors->has('guest_post_price') || $errors->has('link_insertion_price'))<p class="form-hint">Enter at least one general service price. You may leave the other service empty.</p>@endif
                </section>

                <section class="listing-section" aria-labelledby="listing-grey-heading">
                    <div class="listing-section-heading"><span>06</span><div><h2 id="listing-grey-heading">Grey Niche Pricing</h2><p>Enable and price each category independently. Disabled categories are not orderable.</p></div></div>
                    <div class="grey-niche-grid">
                        @foreach ($greyNicheOptions as $niche => $label)
                            @php($nicheValue = is_array($savedGreyPricing[$niche] ?? null) ? $savedGreyPricing[$niche] : ['enabled' => false, 'price' => ''])
                            <article class="grey-niche-card">
                                <div class="listing-toggle-card"><div><strong>{{ $label }}</strong><small>{{ !empty($nicheValue['enabled']) ? 'Available to customers' : 'Not available to customers' }}</small></div><label class="listing-switch"><input type="hidden" name="grey_niches[{{ $niche }}][enabled]" value="0"><input type="checkbox" name="grey_niches[{{ $niche }}][enabled]" value="1" @checked((bool) ($nicheValue['enabled'] ?? false)) data-grey-toggle><span></span></label></div>
                                <div class="usd-field grey-niche-price" @if (empty($nicheValue['enabled'])) hidden @endif><span>USD</span><input class="form-control" name="grey_niches[{{ $niche }}][price]" type="number" min="0.01" max="1000000" step="0.01" value="{{ $nicheValue['price'] ?? '' }}" aria-label="{{ $label }} price in USD">@error("grey_niches.$niche.price")<p class="field-error">{{ $message }}</p>@enderror</div>
                            </article>
                        @endforeach
                    </div>
                </section>

                <section class="listing-section" aria-labelledby="listing-samples-heading">
                    <div class="listing-section-heading"><span>07</span><div><h2 id="listing-samples-heading">Sample Post URLs</h2><p>Share up to three published examples with potential buyers.</p></div></div>
                    <div class="sample-url-list" data-sample-url-list>
                        @foreach ($savedSampleUrls as $index => $sampleUrl)
                            <div class="sample-url-row"><input class="form-control" type="url" name="sample_post_urls[]" value="{{ $sampleUrl }}" placeholder="https://example.com/sample-article" maxlength="2048"><button class="btn btn-outline-secondary" type="button" data-remove-url @if ($loop->first) hidden @endif>Remove</button></div>
                            @error("sample_post_urls.$index")<p class="field-error">{{ $message }}</p>@enderror
                        @endforeach
                    </div>
                    <button class="btn btn-outline-primary btn-sm mt-2" type="button" data-add-url>Add another URL</button>
                    @error('sample_post_urls')<p class="field-error">{{ $message }}</p>@enderror
                    @error('sample_post_urls.*')<p class="field-error">{{ $message }}</p>@enderror
                </section>

                <section class="listing-section" aria-labelledby="listing-notes-heading">
                    <div class="listing-section-heading"><span>08</span><div><h2 id="listing-notes-heading">Notes &amp; Special Requirements</h2><p>Share editorial instructions that help buyers submit content correctly.</p></div></div>
                    <div class="listing-field"><label class="form-label" for="special_requirements">Publishing notes</label><textarea class="form-control" id="special_requirements" name="special_requirements" rows="6" maxlength="10000" placeholder="Content guidelines, restricted topics, link placement, image and editorial requirements...">{{ old('special_requirements', $website->special_requirements) }}</textarea>@error('special_requirements')<p class="field-error">{{ $message }}</p>@enderror</div>
                </section>

                <div class="listing-action-bar">
                    <a class="btn btn-outline-secondary" href="{{ route($formRoutePrefix.'.index') }}">Cancel</a>
                    <button class="btn btn-outline-primary" type="submit" name="action" value="draft">{{ $isEditing ? 'Save as Draft' : 'Save as Draft' }}</button>
                    <button class="btn btn-outline-primary" type="submit" name="action" value="submit" formaction="{{ route('publisher.websites.preview') }}" formtarget="_blank" formnovalidate>Preview Listing</button>
                    <button class="btn btn-primary" type="submit" name="action" value="submit">{{ $isEditing ? 'Submit for Approval' : 'Submit for Approval' }}</button>
                </div>
            </form>
            @php($currentSeoFetch = $currentSeoFetch ?? null)
            <section class="profile-section seo-analysis-panel" id="seo-analysis" aria-labelledby="seo-analysis-heading" @if ($currentSeoFetch && in_array($currentSeoFetch->status, ['pending', 'analyzing'], true)) data-current-fetch-id="{{ $currentSeoFetch->uuid }}" data-current-fetch-url="{{ route($formRoutePrefix.'.seo.status', $currentSeoFetch->uuid) }}" @endif>
                <div class="publisher-heading seo-analysis-heading">
                    <div>
                        <p class="eyebrow">Website analytics</p>
                        <h2 id="seo-analysis-heading">SEO analysis</h2>
                        <p>Metrics are fetched from the providers below. Missing credentials or provider data are shown as N/A.</p>
                    </div>
                    @if ($isEditing)
                        <form method="POST" action="{{ route($formRoutePrefix.'.seo.refresh', $website) }}">
                            @csrf
                            <button class="btn btn-outline-primary" type="submit">Refresh SEO data</button>
                        </form>
                    @endif
                </div>
                <div class="seo-analysis-meta">
                    <span>Analysis status</span>
                    @php($analysisStatus = $website->seo_analysis_status ?? 'pending')
                    <span class="status-badge status-{{ $analysisStatus }}" data-seo-analysis-status>{{ str($analysisStatus)->replace('_', ' ')->headline() }}</span>
                    <span>Last updated</span>
                    <strong data-seo-fetched-at>{{ $website->seo_analyzed_at?->format('Y-m-d H:i T') ?? 'Never' }}</strong>
                </div>
                @if (! $isEditing)
                    <p class="form-hint">Submit this website to automatically start its first analysis.</p>
                @endif
                <div class="seo-highlight-grid">
                    @foreach ($coreSeoMetrics as $label => $value)
                        <article class="seo-highlight-card">
                            <span>{{ $label }}</span>
                            <strong>{{ $value !== null ? (is_numeric($value) ? rtrim(rtrim(number_format((float) $value, 2, '.', ','), '0'), '.') : $value) : 'N/A' }}</strong>
                        </article>
                    @endforeach
                </div>
                <div class="seo-provider-grid">
                    @foreach ($seoProviders as $providerKey => $provider)
                        @php($providerData = $seoData[$providerKey] ?? [])
                        @php($providerStatus = $providerData['status'] ?? ($providerKey === 'moz' ? 'not_configured' : 'pending'))
                        <article class="seo-provider-card" data-provider-card="{{ $providerKey }}">
                            <div class="seo-provider-title">
                                <h3>{{ $provider['name'] }}</h3>
                                <span class="status-badge status-{{ $providerStatus }}" data-provider-status>{{ str($providerStatus)->replace('_', ' ')->headline() }}</span>
                            </div>
                            <dl class="seo-provider-metrics">
                                @foreach ($provider['metrics'] as $metricKey => $label)
                                    @php($metricValue = $providerData['metrics'][$metricKey] ?? null)
                                    <div>
                                        <dt>{{ $label }}</dt>
                                        <dd data-provider-metric="{{ $metricKey }}">
                                            @if (is_array($metricValue))
                                                {{ $metricValue !== [] ? json_encode($metricValue, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) : 'N/A' }}
                                            @elseif ($metricValue !== null)
                                                {{ is_numeric($metricValue) ? rtrim(rtrim(number_format((float) $metricValue, 2, '.', ','), '0'), '.') : $metricValue }}
                                            @else
                                                N/A
                                            @endif
                                        </dd>
                                    </div>
                                @endforeach
                            </dl>
                            @if (! empty($providerData['message']))
                                <p class="seo-provider-message" data-provider-message>{{ $providerData['message'] }}</p>
                            @elseif (! $isEditing)
                                <p class="seo-provider-message" data-provider-message>Analysis starts after website submission.</p>
                            @else
                                <p class="seo-provider-message" data-provider-message></p>
                            @endif
                        </article>
                    @endforeach
                </div>
                @if ($isEditing && $seoHistory->isNotEmpty())
                    <div class="seo-history">
                        <h3>Metric history</h3>
                        <div class="table-responsive">
                            <table class="table listing-table align-middle">
                                <thead><tr><th>Analyzed</th><th>Domain</th><th>Provider</th><th>Status</th><th>Snapshot</th></tr></thead>
                                <tbody>
                                    @foreach ($seoHistory as $snapshot)
                                        <tr>
                                            <td>{{ $snapshot->analyzed_at->format('Y-m-d H:i T') }}</td>
                                            <td>{{ $snapshot->domain }}</td>
                                            <td>{{ $seoProviders[$snapshot->provider]['name'] ?? str($snapshot->provider)->headline() }}</td>
                                            <td>{{ str($snapshot->status)->replace('_', ' ')->headline() }}</td>
                                            <td><details><summary>View metrics</summary><code>{{ json_encode($snapshot->metrics, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}</code></details></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
            </section>
            @if ($isEditing)
                @php($verificationStatus = $website->verification_status ?? 'pending')
                @php($metaTag = '<meta name="yourmarketplace-verification" content="'.$website->verification_token.'">')
                <section class="profile-section verification-panel" aria-labelledby="verification-heading">
                    <p class="eyebrow">Website ownership</p>
                    <h2 id="verification-heading">Ownership verification</h2>
                    <div class="verification-summary">
                        <div><strong>Website URL</strong><a href="https://{{ $website->domain }}/" target="_blank" rel="noopener noreferrer">https://{{ $website->domain }}/</a></div>
                        <div><strong>Status</strong><span class="status-badge status-{{ $verificationStatus }}">{{ ucfirst($verificationStatus) }}</span></div>
                        <div><strong>Method</strong><span>HTML Meta Tag</span></div>
                        @if ($website->verified_at)<div><strong>Verified at</strong><span>{{ $website->verified_at->format('Y-m-d H:i T') }}</span></div>@endif
                    </div>
                    <div class="verification-token">
                        <label class="form-label" for="verification-token">Unique verification token</label>
                        <div class="verification-copy-row">
                            <input class="form-control" id="verification-token" type="text" value="{{ $website->verification_token }}" readonly>
                            <button class="btn btn-outline-secondary" type="button" data-copy-value="{{ $website->verification_token }}" aria-label="Copy verification token">Copy token</button>
                        </div>
                        <label class="form-label mt-3" for="verification-meta">Meta tag to add to your homepage</label>
                        <div class="verification-copy-row">
                            <input class="form-control" id="verification-meta" type="text" value="{{ $metaTag }}" readonly>
                            <button class="btn btn-outline-secondary" type="button" data-copy-value="{{ $metaTag }}" aria-label="Copy verification meta tag">Copy meta tag</button>
                        </div>
                        <p class="form-hint" data-copy-feedback role="status" aria-live="polite"></p>
                    </div>
                    <h3 class="verification-instructions-title">How to verify</h3>
                    <ol class="verification-instructions">
                        <li>Copy the generated meta tag above.</li>
                        <li>Open the homepage source or template for <strong>{{ $website->domain }}</strong>.</li>
                        <li>Place the tag inside the homepage <code>&lt;head&gt;</code> section. In WordPress, edit your theme/header or use a trusted header-code plugin; in Laravel, add it to the homepage Blade layout; for custom HTML, edit the homepage file.</li>
                        <li>Publish the change and confirm the tag is present in the publicly accessible homepage HTML.</li>
                        <li>Return here and select Verify website.</li>
                    </ol>
                    @if ($verificationStatus !== 'verified')
                        <form method="POST" action="{{ route($formRoutePrefix.'.verify', $website) }}" data-verification-form>
                            @csrf
                            <button class="btn btn-primary" type="submit" data-verification-submit>
                                <span data-verification-label>Verify website</span>
                                <span class="verification-spinner" data-verification-spinner hidden aria-hidden="true"></span>
                            </button>
                            <span class="visually-hidden" data-verification-progress role="status" aria-live="polite"></span>
                            <p class="form-hint">You can retry after a failed check; verification attempts are limited to one per minute.</p>
                        </form>
                    @else
                        <p class="verification-confirmation">Ownership was verified. Listing approval is a separate review.</p>
                    @endif
                </section>
            @endif
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        (() => {
            const form = document.querySelector('.listing-form');
            if (!form) return;

            const writingDetails = form.querySelector('[data-writing-details]');
            const writingInputs = form.querySelectorAll('input[name="writes_content"][type="radio"]');
            const updateWriting = () => {
                const writesContent = form.querySelector('input[name="writes_content"][type="radio"]:checked')?.value === '1';
                writingDetails.hidden = !writesContent;
                writingDetails.querySelectorAll('input').forEach((input) => {
                    input.disabled = !writesContent;
                });
            };
            writingInputs.forEach((input) => input.addEventListener('change', updateWriting));
            updateWriting();

            form.querySelectorAll('[data-grey-toggle]').forEach((toggle) => {
                toggle.addEventListener('change', () => {
                    const card = toggle.closest('.grey-niche-card');
                    card.querySelector('.grey-niche-price').hidden = !toggle.checked;
                    card.querySelector('.listing-toggle-card small').textContent = toggle.checked
                        ? 'Available to customers'
                        : 'Not available to customers';
                });
            });

            const list = form.querySelector('[data-sample-url-list]');
            const addUrlButton = form.querySelector('[data-add-url]');
            const syncUrlRows = () => {
                const rows = [...list.querySelectorAll('.sample-url-row')];
                rows.forEach((row) => {
                    row.querySelector('[data-remove-url]').hidden = rows.length === 1;
                });
                addUrlButton.disabled = rows.length >= 3;
                if (rows.length === 0) addUrlButton.click();
            };
            if (list.querySelectorAll('.sample-url-row').length === 0) addUrlButton.click();
            addUrlButton.addEventListener('click', () => {
                if (list.querySelectorAll('.sample-url-row').length >= 3) return;
                const row = document.createElement('div');
                row.className = 'sample-url-row';
                row.innerHTML = '<input class="form-control" type="url" name="sample_post_urls[]" placeholder="https://example.com/sample-article" maxlength="2048"><button class="btn btn-outline-secondary" type="button" data-remove-url>Remove</button>';
                list.append(row);
                syncUrlRows();
            });
            list.addEventListener('click', (event) => {
                if (!event.target.matches('[data-remove-url]')) return;
                event.target.closest('.sample-url-row').remove();
                syncUrlRows();
            });
            syncUrlRows();

            const fetchButton = form.querySelector('[data-check-fetch]');
            const fetchStatus = form.querySelector('[data-seo-fetch-status]');
            const analysisPanel = document.querySelector('#seo-analysis');
            const statusText = (message) => {
                if (fetchStatus) fetchStatus.textContent = message;
            };
            const applyFetch = (payload) => {
                const metrics = payload.metrics ?? {};
                const sources = metrics.sources ?? {};
                const fetchedAt = payload.fetched_at ? new Date(payload.fetched_at) : null;
                const fetchedLabel = fetchedAt && !Number.isNaN(fetchedAt.valueOf())
                    ? fetchedAt.toLocaleString()
                    : 'time unavailable';

                form.querySelectorAll('[data-seo-input]').forEach((input) => {
                    const key = input.dataset.seoInput;
                    const value = metrics[key];
                    const source = sources[key];
                    const sourceLabel = form.querySelector(`[data-seo-source="${key}"]`);
                    if (value !== null && value !== undefined) {
                        if (input.value === '') input.value = String(value);
                        if (sourceLabel) {
                            sourceLabel.textContent = `Source: ${source ?? 'SEO provider'} · fetched ${fetchedLabel}${input.value === String(value) ? '' : ' · manual value preserved'}`;
                        }
                    } else if (sourceLabel) {
                        sourceLabel.textContent = 'Provider returned no value; manual entry is available.';
                    }
                });

                const countries = form.querySelector('[data-top-countries]');
                if (countries && Array.isArray(metrics.top_countries) && metrics.top_countries.length > 0) {
                    countries.textContent = JSON.stringify(metrics.top_countries);
                    const countrySource = form.querySelector('[data-top-countries-source]');
                    if (countrySource) countrySource.textContent = `Source: ${sources.top_countries ?? 'Ahrefs'} · fetched ${fetchedLabel}`;
                }

                Object.entries(payload.providers ?? {}).forEach(([provider, details]) => {
                    const card = document.querySelector(`[data-provider-card="${provider}"]`);
                    if (!card) return;
                    const badge = card.querySelector('[data-provider-status]');
                    if (badge) {
                        badge.className = `status-badge status-${details.status}`;
                        badge.textContent = details.status.replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
                    }
                    const message = card.querySelector('[data-provider-message]');
                    if (message) message.textContent = details.message ?? '';
                    Object.entries(details.metrics ?? {}).forEach(([key, value]) => {
                        const output = card.querySelector(`[data-provider-metric="${key}"]`);
                        if (output) output.textContent = value === null ? 'N/A' : (typeof value === 'object' ? JSON.stringify(value) : String(value));
                    });
                });

                const analysisBadge = document.querySelector('[data-seo-analysis-status]');
                if (analysisBadge) {
                    analysisBadge.className = `status-badge status-${payload.status}`;
                    analysisBadge.textContent = payload.status.replaceAll('_', ' ').replace(/\b\w/g, (letter) => letter.toUpperCase());
                }
                const lastUpdated = document.querySelector('[data-seo-fetched-at]');
                if (lastUpdated && fetchedAt && !Number.isNaN(fetchedAt.valueOf())) {
                    lastUpdated.textContent = fetchedAt.toLocaleString();
                }
                const errors = Object.entries(payload.errors ?? {}).map(([provider, message]) => `${provider}: ${message}`);
                if (payload.status === 'complete') {
                    statusText(`Metrics fetched successfully. Last updated ${fetchedLabel}.`);
                } else if (errors.length > 0) {
                    statusText(`Metrics fetch finished with provider issues: ${errors.join(' ')}`);
                } else {
                    statusText(`Metrics fetch finished with status: ${payload.status}. You can enter unavailable values manually.`);
                }
            };
            const pollFetch = async (statusUrl) => {
                for (let attempt = 0; attempt < 30; attempt += 1) {
                    const response = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
                    if (!response.ok) throw new Error('Could not read metric fetch status.');
                    const payload = await response.json();
                    if (!['pending', 'analyzing'].includes(payload.status)) {
                        applyFetch(payload);
                        return;
                    }
                    statusText(payload.status === 'pending'
                        ? 'Request queued. Fetching Moz and Ahrefs metrics…'
                        : 'Providers are fetching metrics…');
                    await new Promise((resolve) => window.setTimeout(resolve, 2000));
                }
                statusText('Still queued or processing. A background queue worker must be running; you can continue editing and check again shortly.');
            };

            if (fetchButton) {
                fetchButton.addEventListener('click', async () => {
                    const label = fetchButton.querySelector('[data-fetch-label]');
                    const spinner = fetchButton.querySelector('[data-fetch-spinner]');
                    fetchButton.disabled = true;
                    if (label) label.textContent = 'Checking & fetching…';
                    if (spinner) spinner.hidden = false;
                    statusText('Checking whether this domain is already listed…');
                    try {
                        const response = await fetch(fetchButton.dataset.checkUrl, {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                            },
                            body: JSON.stringify({ domain: form.querySelector('#domain').value }),
                        });
                        const payload = await response.json();
                        if (response.status === 409) {
                            statusText(payload.message ?? 'This domain is already registered.');
                            return;
                        }
                        if (!response.ok) {
                            statusText(payload.errors?.domain?.[0] ?? payload.message ?? 'The domain could not be checked.');
                            return;
                        }
                        statusText('Domain is available. Fetching provider metrics…');
                        const statusUrl = fetchButton.dataset.statusUrlTemplate.replace('__FETCH_UUID__', encodeURIComponent(payload.id));
                        await pollFetch(statusUrl);
                    } catch {
                        statusText('Could not complete the metric request. You can still enter values manually and submit the listing.');
                    } finally {
                        fetchButton.disabled = false;
                        if (label) label.textContent = 'Check & Fetch Metrics';
                        if (spinner) spinner.hidden = true;
                    }
                });
            }

            if (analysisPanel?.dataset.currentFetchId && analysisPanel.dataset.currentFetchUrl) {
                statusText('SEO metric refresh queued…');
                pollFetch(analysisPanel.dataset.currentFetchUrl).catch(() => {
                    statusText('Could not read refresh status. You can continue editing and refresh this page later.');
                });
            }
        })();
    </script>
    @if ($isEditing)
        <script>
            document.querySelectorAll('[data-copy-value]').forEach((button) => {
                button.addEventListener('click', async () => {
                    const feedback = document.querySelector('[data-copy-feedback]');

                    try {
                        await navigator.clipboard.writeText(button.dataset.copyValue);
                        feedback.textContent = 'Copied to clipboard.';
                    } catch {
                        feedback.textContent = 'Clipboard access failed. Select and copy the value manually.';
                    }
                });
            });

            document.querySelector('[data-verification-form]')?.addEventListener('submit', () => {
                const button = document.querySelector('[data-verification-submit]');
                button.disabled = true;
                document.querySelector('[data-verification-label]').textContent = 'Checking website…';
                document.querySelector('[data-verification-spinner]').hidden = false;
                document.querySelector('[data-verification-progress]').textContent = 'Website verification is in progress.';
            });
        </script>
    @endif
@endpush
