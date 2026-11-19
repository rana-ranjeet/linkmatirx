@extends('layouts.site')

@section('title', 'Publisher dashboard')

@section('content')
    <section class="publisher-dashboard">
        <div class="publisher-dashboard-heading">
            <div>
                <p class="eyebrow">Overview</p>
                <h1>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ auth()->user()->name }}</h1>
                <p>Here’s what’s happening with your publisher account.</p>
            </div>
            <a class="btn btn-primary publisher-add-website" href="{{ route('publisher.websites.create') }}">
                <span aria-hidden="true">+</span> Add website
            </a>
        </div>

        <div class="publisher-stat-grid" aria-label="Publisher account summary">
            <article class="publisher-stat-card">
                <div class="publisher-stat-top"><span>Total websites</span><span class="publisher-stat-icon" aria-hidden="true">↗</span></div>
                <strong>{{ number_format($websiteStats['total']) }}</strong>
                <small>Your submitted listings</small>
            </article>
            <article class="publisher-stat-card">
                <div class="publisher-stat-top"><span>Live listings</span><span class="publisher-stat-icon" aria-hidden="true">✓</span></div>
                <strong>{{ number_format($websiteStats['available']) }}</strong>
                <small>Available in the marketplace</small>
            </article>
            <article class="publisher-stat-card">
                <div class="publisher-stat-top"><span>Under review</span><span class="publisher-stat-icon" aria-hidden="true">◷</span></div>
                <strong>{{ number_format($websiteStats['pending']) }}</strong>
                <small>Awaiting listing review</small>
            </article>
            <article class="publisher-stat-card">
                <div class="publisher-stat-top"><span>Open support</span><span class="publisher-stat-icon" aria-hidden="true">?</span></div>
                <strong>{{ number_format($openSupportCount) }}</strong>
                <small>{{ \Illuminate\Support\Str::plural('request', $openSupportCount) }} awaiting a response</small>
            </article>
        </div>

        <section class="publisher-dashboard-panel publisher-recent-panel" aria-labelledby="recent-websites-title">
            <div class="publisher-panel-heading">
                <div>
                    <h2 id="recent-websites-title">Your websites</h2>
                    <p>Monitor listing status and open website analytics.</p>
                </div>
                <a class="publisher-view-all" href="{{ route('publisher.websites.index') }}">View all websites <span aria-hidden="true">→</span></a>
            </div>

            @if ($recentWebsites->isNotEmpty())
                <div class="publisher-website-list">
                    @foreach ($recentWebsites as $website)
                        @php
                            $isEligible = $website->verification_status === 'verified' || $website->verification_override_at !== null;
                            $listingLabel = match (true) {
                                $website->status === 'rejected' => 'Rejected',
                                $website->status === 'pending' => 'Under review',
                                $website->status === 'approved' && ! $isEligible => 'Needs verification',
                                $website->status === 'approved' && ! $website->is_active => 'Paused',
                                $website->status === 'approved' => 'Live',
                                default => str($website->status)->headline(),
                            };
                            $seoLabel = str($website->seo_analysis_status ?? 'pending')->replace('_', ' ')->headline();
                        @endphp
                        <article class="publisher-website-row">
                            <div class="publisher-website-identity">
                                <span class="publisher-site-avatar" aria-hidden="true">{{ strtoupper(substr($website->domain, 0, 1)) }}</span>
                                <div>
                                    <a class="publisher-website-domain" href="{{ route('publisher.websites.edit', $website) }}">{{ $website->domain }}</a>
                                    <span>{{ $website->category?->name ?? 'Website listing' }}</span>
                                </div>
                            </div>
                            <div class="publisher-website-detail">
                                <span class="publisher-detail-label">Listing status</span>
                                <span class="publisher-pill publisher-pill-{{ $website->status === 'rejected' ? 'danger' : ($website->status === 'approved' && $isEligible && $website->is_active ? 'success' : 'neutral') }}">
                                    <i aria-hidden="true"></i>{{ $listingLabel }}
                                </span>
                            </div>
                            <div class="publisher-website-detail">
                                <span class="publisher-detail-label">SEO analysis</span>
                                <span class="publisher-seo-status">
                                    <i class="publisher-seo-dot publisher-seo-dot-{{ in_array($website->seo_analysis_status, ['complete', 'partial'], true) ? 'ready' : ($website->seo_analysis_status === 'failed' ? 'error' : 'idle') }}" aria-hidden="true"></i>
                                    {{ $seoLabel }}
                                </span>
                            </div>
                            <div class="publisher-website-detail publisher-website-updated">
                                <span class="publisher-detail-label">Last analyzed</span>
                                <span>{{ $website->seo_analyzed_at?->diffForHumans() ?? 'Not analyzed' }}</span>
                            </div>
                            <a class="publisher-row-action" href="{{ route('publisher.websites.edit', $website) }}" aria-label="View {{ $website->domain }} details and analytics">View details <span aria-hidden="true">→</span></a>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="publisher-dashboard-empty">
                    <span class="publisher-empty-icon" aria-hidden="true">↗</span>
                    <h3>Your first website starts here</h3>
                    <p>Add your website to create a marketplace listing and get its SEO metrics analyzed.</p>
                    <a class="btn btn-primary" href="{{ route('publisher.websites.create') }}">Add your first website</a>
                </div>
            @endif
        </section>

        <section class="publisher-shortcuts" aria-label="Account shortcuts">
            <a class="publisher-shortcut-card" href="{{ route('profile.edit') }}">
                <span class="publisher-shortcut-icon" aria-hidden="true">◉</span>
                <span><strong>Publisher profile</strong><small>{{ $profile?->business_name ?: 'Complete your business details' }}</small></span>
                <span class="publisher-shortcut-arrow" aria-hidden="true">→</span>
            </a>
            <a class="publisher-shortcut-card" href="{{ route('profile.edit') }}#payout-details">
                <span class="publisher-shortcut-icon" aria-hidden="true">$</span>
                <span><strong>Payout details</strong><small>Manage your bank information</small></span>
                <span class="publisher-shortcut-arrow" aria-hidden="true">→</span>
            </a>
            <a class="publisher-shortcut-card" href="{{ route('publisher.orders.index') }}">
                <span class="publisher-shortcut-icon" aria-hidden="true">✉</span>
                <span><strong>Orders &amp; messages</strong><small>{{ $orderCount }} {{ \Illuminate\Support\Str::plural('order', $orderCount) }} · {{ $unreadOrderMessages }} unread</small></span>
                <span class="publisher-shortcut-arrow" aria-hidden="true">→</span>
            </a>
            <a class="publisher-shortcut-card" href="{{ route('publisher.support.index') }}">
                <span class="publisher-shortcut-icon" aria-hidden="true">?</span>
                <span><strong>Need help?</strong><small>Contact publisher support</small></span>
                <span class="publisher-shortcut-arrow" aria-hidden="true">→</span>
            </a>
        </section>
    </section>
@endsection
