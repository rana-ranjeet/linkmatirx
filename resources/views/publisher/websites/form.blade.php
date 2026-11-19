@extends('layouts.site')

@php($isEditing = $website->exists)
@php($seoProviders = [
    'semrush' => ['name' => 'SEMrush', 'metrics' => ['authority_score' => 'Authority Score', 'organic_traffic' => 'Organic Traffic', 'paid_traffic' => 'Paid Traffic', 'organic_keywords' => 'Organic Keywords', 'backlinks' => 'Backlinks']],
    'ahrefs' => ['name' => 'Ahrefs', 'metrics' => ['domain_rating' => 'Domain Rating (DR)', 'url_rating' => 'URL Rating (UR)', 'referring_domains' => 'Referring Domains', 'total_backlinks' => 'Total Backlinks', 'new_backlinks' => 'New Backlinks', 'lost_backlinks' => 'Lost Backlinks']],
    'similarweb' => ['name' => 'Similarweb', 'metrics' => ['monthly_visits' => 'Monthly Visits', 'total_website_traffic' => 'Total Website Traffic', 'bounce_rate' => 'Bounce Rate', 'pages_per_visit' => 'Pages Per Visit', 'average_visit_duration' => 'Average Visit Duration', 'traffic_sources' => 'Traffic Sources', 'country_wise_traffic' => 'Country-wise Traffic']],
    'moz' => ['name' => 'Moz', 'metrics' => ['domain_authority' => 'Domain Authority (DA)', 'page_authority' => 'Page Authority (PA)', 'spam_score' => 'Spam Score', 'linking_root_domains' => 'Linking Root Domains']],
    'majestic' => ['name' => 'Majestic', 'metrics' => ['trust_flow' => 'Trust Flow (TF)', 'citation_flow' => 'Citation Flow (CF)', 'topical_trust_flow' => 'Topical Trust Flow', 'external_backlinks' => 'External Backlinks', 'referring_domains' => 'Referring Domains']],
])
@php($seoData = $website->seo_metrics ?? [])
@php($coreSeoMetrics = [
    'DR' => $seoData['ahrefs']['metrics']['domain_rating'] ?? null,
    'DA' => $seoData['moz']['metrics']['domain_authority'] ?? null,
    'TF' => $seoData['majestic']['metrics']['trust_flow'] ?? null,
    'CF' => $seoData['majestic']['metrics']['citation_flow'] ?? null,
    'Authority Score' => $seoData['semrush']['metrics']['authority_score'] ?? null,
    'Monthly Traffic' => $seoData['similarweb']['metrics']['monthly_visits'] ?? null,
])

@section('title', $isEditing ? 'Edit website' : 'Add a website')

@section('content')
    <section class="page-hero">
        <div class="container">
            <a class="back-link" href="{{ route('publisher.websites.index') }}">&larr; Your websites</a>
            <p class="eyebrow mt-3">Publisher workspace</p>
            <h1>{{ $isEditing ? 'Edit website listing' : 'Add a website' }}</h1>
            <p>Provide accurate listing details. Provider metrics are fetched after submission; publisher-reported traffic remains separate.</p>
        </div>
    </section>
    <section class="section-space">
        <div class="container form-page">
            @if ($isEditing && $website->status === 'approved')
                <div class="alert alert-info">Submitting changes to an approved listing will return it to review before it is public again.</div>
            @endif
            <form method="POST" action="{{ $formAction }}" class="form-panel form-stack">
                @csrf
                @if ($formMethod === 'PUT') @method('PUT') @endif
                <div>
                    <label class="form-label" for="domain">Website domain</label>
                    <input class="form-control" id="domain" name="domain" type="text" value="{{ old('domain', $website->domain) }}" placeholder="example.com" required autocomplete="url">
                    <small class="form-hint">Enter the domain only, without https:// or a page path.</small>
                    @error('domain')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="category_id">Niche</label>
                    <select class="form-select" id="category_id" name="category_id">
                        <option value="">Select a category</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected((string) old('category_id', $website->category_id) === (string) $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="description">Description</label>
                    <textarea class="form-control" id="description" name="description" rows="5" maxlength="10000" placeholder="Describe the publication and the topics it covers.">{{ old('description', $website->description) }}</textarea>
                    @error('description')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="language_code">Language code</label>
                    <input class="form-control" id="language_code" name="language_code" type="text" maxlength="10" value="{{ old('language_code', $website->language_code) }}" placeholder="en">
                    @error('language_code')<p class="field-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <h2 class="h5">Monthly traffic (optional)</h2>
                    <p class="form-hint">These figures are entered by you and are not automatically verified by LINKVIO.</p>
                    <div class="form-row">
                        <div>
                            <label class="form-label" for="monthly_visitors">Website visitors per month</label>
                            <input class="form-control" id="monthly_visitors" name="monthly_visitors" type="number" min="0" max="4294967295" step="1" value="{{ old('monthly_visitors', $website->monthly_visitors) }}">
                            <small class="form-hint">Your site's monthly visitors from an analytics tool.</small>
                            @error('monthly_visitors')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="form-label" for="organic_traffic">Ahrefs organic traffic per month</label>
                            <input class="form-control" id="organic_traffic" name="organic_traffic" type="number" min="0" max="4294967295" step="1" value="{{ old('organic_traffic', $website->organic_traffic) }}">
                            <small class="form-hint">Enter the monthly organic traffic estimate shown in Ahrefs.</small>
                            @error('organic_traffic')<p class="field-error">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </div>
                <div class="form-row">
                    <div>
                        <label class="form-label" for="guest_post_price">Guest post price (USD)</label>
                        <input class="form-control" id="guest_post_price" name="guest_post_price" type="number" min="0.01" max="1000000" step="0.01" value="{{ old('guest_post_price', $website->guest_post_price_cents !== null ? number_format($website->guest_post_price_cents / 100, 2, '.', '') : '') }}">
                        @error('guest_post_price')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="link_insertion_price">Link insertion price (USD)</label>
                        <input class="form-control" id="link_insertion_price" name="link_insertion_price" type="number" min="0.01" max="1000000" step="0.01" value="{{ old('link_insertion_price', $website->link_insertion_price_cents !== null ? number_format($website->link_insertion_price_cents / 100, 2, '.', '') : '') }}">
                        @error('link_insertion_price')<p class="field-error">{{ $message }}</p>@enderror
                    </div>
                </div>
                @if ($errors->has('guest_post_price') || $errors->has('link_insertion_price'))
                    <p class="form-hint">Enter at least one service price. You may leave the other service empty.</p>
                @endif
                <div class="form-actions">
                    <a class="btn btn-outline-secondary" href="{{ route('publisher.websites.index') }}">Cancel</a>
                    <button class="btn btn-primary" type="submit">{{ $isEditing ? 'Save and submit for review' : 'Submit website for review' }}</button>
                </div>
            </form>
            <section class="profile-section seo-analysis-panel" id="seo-analysis" aria-labelledby="seo-analysis-heading">
                <div class="publisher-heading seo-analysis-heading">
                    <div>
                        <p class="eyebrow">Website analytics</p>
                        <h2 id="seo-analysis-heading">SEO analysis</h2>
                        <p>Metrics are fetched from the providers below. Missing credentials or provider data are shown as N/A.</p>
                    </div>
                    @if ($isEditing)
                        <form method="POST" action="{{ route('publisher.websites.seo.refresh', $website) }}">
                            @csrf
                            <button class="btn btn-outline-primary" type="submit">Refresh SEO data</button>
                        </form>
                    @endif
                </div>
                <div class="seo-analysis-meta">
                    <span>Analysis status</span>
                    @php($analysisStatus = $website->seo_analysis_status ?? 'pending')
                    <span class="status-badge status-{{ $analysisStatus }}">{{ str($analysisStatus)->replace('_', ' ')->headline() }}</span>
                    <span>Last updated</span>
                    <strong>{{ $website->seo_analyzed_at?->format('Y-m-d H:i T') ?? 'Never' }}</strong>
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
                        @php($providerStatus = $providerData['status'] ?? ($isEditing ? 'pending' : 'pending'))
                        <article class="seo-provider-card">
                            <div class="seo-provider-title">
                                <h3>{{ $provider['name'] }}</h3>
                                <span class="status-badge status-{{ $providerStatus }}">{{ str($providerStatus)->replace('_', ' ')->headline() }}</span>
                            </div>
                            <dl class="seo-provider-metrics">
                                @foreach ($provider['metrics'] as $metricKey => $label)
                                    @php($metricValue = $providerData['metrics'][$metricKey] ?? null)
                                    <div>
                                        <dt>{{ $label }}</dt>
                                        <dd>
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
                                <p class="seo-provider-message">{{ $providerData['message'] }}</p>
                            @elseif (! $isEditing)
                                <p class="seo-provider-message">Analysis starts after website submission.</p>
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
                        <form method="POST" action="{{ route('publisher.websites.verify', $website) }}" data-verification-form>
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
