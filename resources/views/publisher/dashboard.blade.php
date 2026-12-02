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

        <section class="publisher-dashboard-panel publisher-recent-panel mt-4" aria-labelledby="publisher-qr-code-title">
            <div class="publisher-panel-heading">
                <div>
                    <h2 id="publisher-qr-code-title">My Custom QR Code</h2>
                    <p>Upload a QR code for buyers. New and replaced codes are reviewed before they become visible.</p>
                </div>
                @if ($customQrCode)
                    <span class="status-badge status-{{ $customQrCode->status }}">{{ str($customQrCode->status)->headline() }}{{ $customQrCode->is_active ? '' : ' · Disabled' }}</span>
                @endif
            </div>
            <div class="d-flex flex-wrap align-items-start gap-4">
                @if ($customQrCode)
                    <div>
                        <img
                            src="{{ route('publisher.qr-code.image') }}?v={{ $customQrCode->updated_at?->timestamp ?? $customQrCode->id }}"
                            alt="Preview of your custom QR code"
                            width="180"
                            height="180"
                            style="max-width: 100%; height: auto; object-fit: contain;"
                            onerror="this.hidden=true; this.nextElementSibling.hidden=false"
                        >
                        <p class="publisher-dashboard-empty" hidden>QR code preview could not be loaded.</p>
                    </div>
                @else
                    <p class="publisher-dashboard-empty">You have not uploaded a custom QR code yet.</p>
                @endif
                <div>
                    <form method="POST" action="{{ route('publisher.qr-code.store') }}" enctype="multipart/form-data">
                        @csrf
                        <label class="form-label" for="publisher-qr-code">{{ $customQrCode ? 'Replace QR code' : 'Upload QR code' }}</label>
                        <input class="form-control" id="publisher-qr-code" type="file" name="qr_code" accept=".png,.jpg,.jpeg,.webp" required>
                        <small class="form-text">PNG, JPG, JPEG or WEBP · Maximum 2 MB</small>
                        @error('qr_code')<p class="field-error">{{ $message }}</p>@enderror
                        <button class="btn btn-primary mt-3" type="submit">{{ $customQrCode ? 'Update QR code' : 'Upload QR code' }}</button>
                    </form>
                    @if ($customQrCode)
                        <form method="POST" action="{{ route('publisher.qr-code.destroy') }}" class="mt-2" onsubmit="return confirm('Remove your custom QR code?')">
                            @csrf @method('DELETE')
                            <button class="btn btn-outline-danger" type="submit">Remove QR code</button>
                        </form>
                    @endif
                </div>
            </div>
        </section>

        <section class="publisher-dashboard-panel publisher-recent-panel" aria-labelledby="publisher-earnings-heading">
            <div class="publisher-panel-heading">
                <div><h2 id="publisher-earnings-heading">Earnings overview</h2><p>Balances are separated by currency.</p></div>
                <a class="publisher-view-all" href="{{ route('publisher.payments.index') }}">Payments &amp; payouts <span aria-hidden="true">→</span></a>
            </div>
            @forelse ($paymentBalances as $balance)
                <div class="publisher-website-row">
                    <div class="publisher-website-identity"><strong>{{ $balance['currency'] }}</strong></div>
                    <div class="publisher-website-detail"><span class="publisher-detail-label">Total earnings</span><strong>{{ $balance['currency'] }} {{ number_format($balance['total_earnings_cents'] / 100, 2) }}</strong></div>
                    <div class="publisher-website-detail"><span class="publisher-detail-label">Pending</span><span>{{ $balance['currency'] }} {{ number_format($balance['pending_earnings_cents'] / 100, 2) }}</span></div>
                    <div class="publisher-website-detail"><span class="publisher-detail-label">Available</span><span>{{ $balance['currency'] }} {{ number_format($balance['available_cents'] / 100, 2) }}</span></div>
                </div>
            @empty
                <p class="publisher-dashboard-empty">Earnings from completed orders will appear here.</p>
            @endforelse
        </section>

        <section class="publisher-dashboard-panel publisher-recent-panel" aria-labelledby="article-orders-title">
            <div class="publisher-panel-heading">
                <div>
                    <h2 id="article-orders-title">Guest post articles</h2>
                    <p>Review buyer submissions and track publishing progress.</p>
                </div>
                <a class="publisher-view-all" href="{{ route('publisher.orders.index') }}">View all orders <span aria-hidden="true">→</span></a>
            </div>
            @if ($articleOrders->isNotEmpty())
                <div class="publisher-website-list">
                    @foreach ($articleOrders as $articleOrder)
                        <a class="publisher-website-row" href="{{ route('publisher.orders.show', $articleOrder) }}">
                            <div class="publisher-website-identity">
                                <span class="publisher-site-avatar" aria-hidden="true">{{ strtoupper(substr($articleOrder->website->domain, 0, 1)) }}</span>
                                <div><strong>{{ $articleOrder->website->domain }}</strong><span>Order #{{ $articleOrder->id }} · {{ $articleOrder->advertiser->name }}</span></div>
                            </div>
                            <div class="publisher-website-detail">
                                <span class="publisher-detail-label">Article status</span>
                                <span>{{ str($articleOrder->article->status)->replace('_', ' ')->headline() }}</span>
                            </div>
                            <span class="publisher-row-action">Open article <span aria-hidden="true">→</span></span>
                        </a>
                    @endforeach
                </div>
            @else
                <p class="publisher-dashboard-empty">Paid guest post article orders will appear here.</p>
            @endif
        </section>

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
        <section class="publisher-dashboard-panel mt-4" aria-labelledby="publisher-account-details-heading">
            <div class="publisher-panel-heading">
                <div>
                    <h2 id="publisher-account-details-heading">Account details</h2>
                    <p>Business information saved to your publisher profile.</p>
                </div>
                <a class="publisher-view-all" href="{{ route('profile.edit') }}">Edit account details <span aria-hidden="true">→</span></a>
            </div>
            @if ($profile)
                <dl class="listing-public-grid">
                    <div><dt>Business name</dt><dd>{{ $profile->business_name ?: 'Not provided' }}</dd></div>
                    <div><dt>Business type</dt><dd>{{ $profile->business_type ? str($profile->business_type)->headline() : 'Not provided' }}</dd></div>
                    <div><dt>Country</dt><dd>{{ $profile->country_code ?: 'Not provided' }}</dd></div>
                    <div><dt>Phone</dt><dd>{{ $profile->phone ?: 'Not provided' }}</dd></div>
                    <div><dt>Preferred currency</dt><dd>{{ $profile->currency ?: 'Not provided' }}</dd></div>
                    <div><dt>Number of sites</dt><dd>{{ $profile->number_of_sites ?? 'Not provided' }}</dd></div>
                    <div><dt>Link types offered</dt><dd>{{ $profile->do_follow_links ? str($profile->do_follow_links)->headline() : 'Not provided' }}</dd></div>
                    <div><dt>Owns the sites</dt><dd>{{ $profile->owns_sites ? str($profile->owns_sites)->headline() : 'Not provided' }}</dd></div>
                    <div><dt>Already selling articles</dt><dd>{{ $profile->already_selling_articles ? str($profile->already_selling_articles)->headline() : 'Not provided' }}</dd></div>
                    @if ($profile->payout_account_number)
                        <div><dt>Payout account holder</dt><dd>{{ $profile->payout_account_holder_name }}</dd></div>
                        <div><dt>Payout bank</dt><dd>{{ $profile->payout_bank_name }}</dd></div>
                        <div><dt>Payout account number</dt><dd>Ending in {{ substr($profile->payout_account_number, -4) }}</dd></div>
                        <div><dt>Payout IFSC</dt><dd>{{ $profile->payout_ifsc_code }}</dd></div>
                    @endif
                </dl>
            @else
                <p class="publisher-dashboard-empty">Your publisher details are not set up yet. <a href="{{ route('profile.edit') }}">Add your account details</a>.</p>
            @endif
        </section>
    </section>
@endsection
