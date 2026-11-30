@extends('layouts.site')

@section('title', 'Listing preview — '.$website->domain)
@section('meta_robots', 'noindex,nofollow')

@section('content')
    <section class="page-hero">
        <div class="container">
            <p class="eyebrow">Private preview</p>
            <h1>{{ $website->domain }}</h1>
            <p>{{ $website->category?->name ?? 'Category not specified' }}</p>
        </div>
    </section>
    <section class="section-space">
        <div class="container detail-grid">
            <article class="detail-main">
                <div class="detail-panel">
                    <h2>About this website</h2>
                    <p>{{ $website->description ?: 'No website description provided.' }}</p>
                    <div class="metric-row metric-row-large">
                        <div><span>Domain Authority</span><strong>{{ $website->domain_authority ?? '—' }}</strong></div>
                        <div><span>Domain Rating</span><strong>{{ $website->domain_rating ?? '—' }}</strong></div>
                        <div><span>Spam Score</span><strong>{{ $website->spam_score !== null ? $website->spam_score.'%' : '—' }}</strong></div>
                        <div><span>Ahrefs Traffic</span><strong>{{ $website->organic_traffic !== null ? number_format($website->organic_traffic) : '—' }}</strong></div>
                    </div>
                </div>
                <div class="detail-panel listing-public-details">
                    <h2>Publishing Details</h2>
                    <dl class="listing-public-grid">
                        <div><dt>Language</dt><dd>{{ $website->language_code ?: 'Not specified' }}</dd></div>
                        <div><dt>Link type</dt><dd>{{ $website->link_type ? str($website->link_type)->headline() : 'Not specified' }}</dd></div>
                        <div><dt>Maximum links</dt><dd>{{ $website->max_links ?? 'Not specified' }}</dd></div>
                        <div><dt>Minimum word count</dt><dd>{{ $website->min_word_count ?? 'Not specified' }}</dd></div>
                        <div><dt>Delivery time</dt><dd>{{ $website->delivery_days ? $website->delivery_days.' days' : 'Not specified' }}</dd></div>
                        <div><dt>Sponsored</dt><dd>{{ $website->is_sponsored ? 'Yes' : 'No' }}</dd></div>
                        <div><dt>Content writing</dt><dd>{{ $website->writes_content ? 'Available'.($website->writing_included_in_guest_post_price ? ' (included)' : '') : 'Not available' }}</dd></div>
                    </dl>
                    @if ($website->sample_post_urls)
                        <h3 class="h5 mt-4">Sample posts</h3>
                        <ul class="sample-post-links">@foreach ($website->sample_post_urls as $sampleUrl)<li><a href="{{ $sampleUrl }}" target="_blank" rel="noopener noreferrer">{{ $sampleUrl }}</a></li>@endforeach</ul>
                    @endif
                    @if ($website->special_requirements)<h3 class="h5 mt-4">Notes &amp; special requirements</h3><p class="listing-special-requirements">{{ $website->special_requirements }}</p>@endif
                </div>
            </article>
            <aside class="detail-panel price-panel">
                <h2>Pricing</h2>
                @if ($website->guest_post_price_cents !== null)<p class="price-line"><span>General guest post</span><strong>USD {{ number_format($website->guest_post_price_cents / 100, 2) }}</strong></p>@endif
                @if ($website->link_insertion_price_cents !== null)<p class="price-line"><span>Link insertion</span><strong>USD {{ number_format($website->link_insertion_price_cents / 100, 2) }}</strong></p>@endif
                @foreach ($website->grey_niche_pricing ?? [] as $niche => $details)
                    @if (($details['enabled'] ?? false) && isset($details['price_cents']))
                        <p class="price-line"><span>{{ str($niche)->headline() }}</span><strong>USD {{ number_format($details['price_cents'] / 100, 2) }}</strong></p>
                    @endif
                @endforeach
                @if ($website->writes_content && $website->article_writing_price_cents !== null)
                    <p class="price-line"><span>Content writing</span><strong>{{ $website->writing_included_in_guest_post_price ? 'Included' : 'USD '.number_format($website->article_writing_price_cents / 100, 2) }}</strong></p>
                @endif
                <p class="form-hint mt-3">This is a private preview; saving or submitting the listing is still required.</p>
            </aside>
        </div>
    </section>
@endsection
