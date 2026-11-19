@extends('layouts.site')

@section('title', $website->domain)
@section('meta_description', Str::limit($website->description ?: 'Publisher website listing for '.$website->domain, 155))

@section('content')
    <section class="page-hero">
        <div class="container">
            <a class="back-link" href="{{ route('marketplace.index') }}">&larr; Back to marketplace</a>
            <p class="eyebrow mt-3">Approved publisher website</p>
            <h1>{{ $website->domain }}</h1>
            <p>{{ $website->category?->name ?? 'Category not specified' }}@if($website->country_code) · {{ $website->country_code }}@endif</p>
        </div>
    </section>
    <section class="section-space">
        <div class="container detail-grid">
            <article class="detail-main">
                <div class="detail-panel">
                    <h2>About this website</h2>
                    <p>{{ $website->description ?: 'The publisher has not added a description yet.' }}</p>
                    <div class="metric-row metric-row-large">
                        <div><span>Domain Rating</span><strong>{{ $website->domain_rating ?? 'Not available' }}</strong></div>
                        <div><span>Domain Authority</span><strong>{{ $website->domain_authority ?? 'Not available' }}</strong></div>
                        <div><span>Monthly visitors (publisher-reported)</span><strong>{{ $website->monthly_visitors !== null ? number_format($website->monthly_visitors) : 'Not available' }}</strong></div>
                        <div><span>Ahrefs organic traffic/mo (publisher-reported)</span><strong>{{ $website->organic_traffic !== null ? number_format($website->organic_traffic) : 'Not available' }}</strong></div>
                        <div><span>Referring domains</span><strong>{{ $website->referring_domains !== null ? number_format($website->referring_domains) : 'Not available' }}</strong></div>
                    </div>
                    @if ($website->metrics_provider && $website->metrics_updated_at)
                        <p class="metric-source">Metrics from {{ $website->metrics_provider }} · updated {{ $website->metrics_updated_at->toDateString() }}</p>
                    @endif
                    <p class="metric-source">Traffic figures are publisher-reported and have not been independently verified by LINKVIO.</p>
                </div>
            </article>
            <aside class="detail-panel price-panel">
                <span class="verified-badge"><span aria-hidden="true">✓</span> Approved listing</span>
                <h2>Available services</h2>
                @if ($website->guest_post_price_cents !== null)
                    <p class="price-line"><span>Guest post</span><strong>{{ $website->currency }} {{ number_format($website->guest_post_price_cents / 100, 2) }}</strong></p>
                @endif
                @if ($website->link_insertion_price_cents !== null)
                    <p class="price-line"><span>Link insertion</span><strong>{{ $website->currency }} {{ number_format($website->link_insertion_price_cents / 100, 2) }}</strong></p>
                @endif
                @if ($website->guest_post_price_cents === null && $website->link_insertion_price_cents === null)
                    <p>Pricing has not been added yet.</p>
                @endif
                @auth
                    @if (auth()->user()->role === \App\Enums\UserRole::Advertiser)
                        @if ($website->guest_post_price_cents !== null || $website->link_insertion_price_cents !== null)
                            <form method="POST" action="{{ route('advertiser.checkout.store', $website) }}" class="mt-3">
                                @csrf
                                <label for="checkout-service">Service</label>
                                <select id="checkout-service" name="service" class="form-control" required>
                                    @if ($website->guest_post_price_cents !== null)
                                        <option value="guest_post">Guest post</option>
                                    @endif
                                    @if ($website->link_insertion_price_cents !== null)
                                        <option value="link_insertion">Link insertion</option>
                                    @endif
                                </select>
                                @if (strtoupper($website->currency) === 'INR')
                                    <label for="checkout-gateway" class="mt-3">Payment method</label>
                                    <select id="checkout-gateway" name="payment_gateway" class="form-control" required>
                                        <option value="razorpay">Razorpay</option>
                                        <option value="stripe">Stripe</option>
                                    </select>
                                @else
                                    <input type="hidden" name="payment_gateway" value="stripe">
                                @endif
                                <label for="checkout-destination-url" class="mt-3">Destination URL</label>
                                <input id="checkout-destination-url" type="url" name="destination_url" class="form-control" maxlength="2048" placeholder="https://example.com/page">
                                <label for="checkout-brief" class="mt-3">Campaign brief</label>
                                <textarea id="checkout-brief" name="brief" class="form-control" rows="4" maxlength="5000" placeholder="Add publication requirements or campaign notes"></textarea>
                                <button class="btn btn-primary w-100 mt-3" type="submit">Continue to secure checkout</button>
                            </form>
                        @endif
                    @else
                        <a class="btn btn-primary w-100" href="{{ route('register', ['role' => 'advertiser']) }}">Switch to an advertiser account to order</a>
                    @endif
                @else
                    <a class="btn btn-primary w-100" href="{{ route('register', ['role' => 'advertiser']) }}">Create an advertiser account to order</a>
                @endauth
                <p class="detail-note">Secure payment processing is provided by Stripe{{ strtoupper($website->currency) === 'INR' ? ' or Razorpay' : '' }}.</p>
            </aside>
        </div>
    </section>
@endsection
