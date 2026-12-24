@extends('layouts.site')

@section('title', 'Admin dashboard')

@section('content')
    <section class="admin-dashboard">
        <div class="admin-dashboard-heading">
            <div>
                <p class="eyebrow">Overview</p>
                <h1>Admin dashboard</h1>
                <p>Marketplace operations at a glance.</p>
            </div>
            <a class="btn btn-primary" href="{{ route('admin.websites.index', ['status' => 'pending']) }}">Review websites <span aria-hidden="true">→</span></a>
        </div>

        <div class="admin-stat-grid" aria-label="Marketplace overview">
            <article class="admin-stat-card">
                <div class="admin-stat-top"><span>Total accounts</span><span class="admin-stat-icon" aria-hidden="true">♙</span></div>
                <strong>{{ number_format($userCounts['total']) }}</strong>
                <small>{{ number_format($userCounts['publishers']) }} publishers · {{ number_format($userCounts['advertisers']) }} advertisers</small>
            </article>
            <article class="admin-stat-card">
                <div class="admin-stat-top"><span>Website listings</span><span class="admin-stat-icon" aria-hidden="true">▤</span></div>
                <strong>{{ number_format($websiteCounts['total']) }}</strong>
                <small>{{ number_format($websiteCounts['approved']) }} approved in the marketplace</small>
            </article>
            <article class="admin-stat-card">
                <div class="admin-stat-top"><span>Pending reviews</span><span class="admin-stat-icon" aria-hidden="true">◷</span></div>
                <strong>{{ number_format($websiteCounts['pending']) }}</strong>
                <small>{{ number_format($websiteCounts['rejected']) }} rejected listings</small>
            </article>
            <article class="admin-stat-card">
                <div class="admin-stat-top"><span>Suspended accounts</span><span class="admin-stat-icon" aria-hidden="true">!</span></div>
                <strong>{{ number_format($userCounts['suspended']) }}</strong>
                <small>Accounts with access suspended</small>
            </article>
        </div>

        <div class="admin-dashboard-columns">
            <section class="admin-dashboard-panel" aria-labelledby="admin-pending-title">
                <div class="admin-panel-heading">
                    <div>
                        <p class="eyebrow">Needs attention</p>
                        <h2 id="admin-pending-title">Pending website reviews</h2>
                    </div>
                    <a class="admin-view-all" href="{{ route('admin.websites.index', ['status' => 'pending']) }}">View all <span aria-hidden="true">→</span></a>
                </div>
                @forelse ($pendingWebsites as $website)
                    <div class="admin-dashboard-row">
                        <div>
                            <strong>{{ $website->domain }}</strong>
                            <small>{{ $website->publisher->name }} · Submitted {{ $website->created_at->toDateString() }}</small>
                        </div>
                        <a class="admin-row-action" href="{{ route('admin.websites.index', ['q' => $website->domain]) }}">Review <span aria-hidden="true">→</span></a>
                    </div>
                @empty
                    <p class="admin-empty-note">No websites are waiting for review.</p>
                @endforelse
            </section>

            <section class="admin-dashboard-panel" aria-labelledby="admin-users-title">
                <div class="admin-panel-heading">
                    <div>
                        <p class="eyebrow">Recently joined</p>
                        <h2 id="admin-users-title">Latest accounts</h2>
                    </div>
                    <a class="admin-view-all" href="{{ route('admin.users.index') }}">View all <span aria-hidden="true">→</span></a>
                </div>
                @forelse ($recentUsers as $user)
                    <div class="admin-dashboard-row">
                        <div class="admin-recent-user">
                            <span class="admin-user-avatar" aria-hidden="true">{{ strtoupper(substr($user->name, 0, 1)) }}</span>
                            <div>
                                <strong>{{ $user->name }}</strong>
                                <small>{{ $user->email }}</small>
                            </div>
                        </div>
                        <span class="status-badge {{ $user->is_suspended ? 'status-rejected' : 'status-approved' }}">{{ $user->is_suspended ? 'Suspended' : str($user->role->value)->headline() }}</span>
                    </div>
                @empty
                    <p class="admin-empty-note">No accounts found.</p>
                @endforelse
            </section>
        </div>

        <section class="admin-finance-note">
            <span class="admin-finance-icon" aria-hidden="true">$</span>
            <div>
                <strong>Sales, commissions, and publisher payouts</strong>
                @forelse ($paymentTotals as $total)
                    <p>{{ $total->currency }} {{ number_format($total->gross_cents / 100, 2) }} received · {{ number_format($total->commission_cents / 100, 2) }} commission · {{ number_format($total->publisher_cents / 100, 2) }} publisher share</p>
                @empty
                    <p>No successful payments have been recorded yet.</p>
                @endforelse
            </div>
            <a class="admin-planned-label" href="{{ route('admin.payments.index') }}">Transactions: {{ $paymentCounts['successful'] }} successful, {{ $paymentCounts['pending'] }} pending, {{ $paymentCounts['failed'] }} failed · {{ $paymentCounts['payouts'] }} payouts waiting</a>
        </section>

        <section class="admin-modules admin-dashboard-modules">
            <div class="admin-panel-heading">
                <div>
                    <p class="eyebrow">Workspace</p>
                    <h2>Administration tools</h2>
                </div>
            </div>
            <div class="admin-module-grid">
                <a class="admin-module-card" href="{{ route('admin.users.index') }}"><strong>Users and roles</strong><span>Search accounts, manage permitted roles, and suspend or reactivate access.</span><small>Available <span aria-hidden="true">→</span></small></a>
                <a class="admin-module-card" href="{{ route('admin.websites.index') }}"><strong>Website reviews</strong><span>Review publisher submissions and manage marketplace inventory.</span><small>Available <span aria-hidden="true">→</span></small></a>
                <a class="admin-module-card" href="{{ route('admin.publisher-qr-codes.index') }}"><strong>Publisher QR codes</strong><span>Review, approve, reject, or disable publisher QR codes.</span><small>Available <span aria-hidden="true">→</span></small></a>
                <a class="admin-module-card" href="{{ route('admin.blog.index') }}"><strong>Blog and CMS</strong><span>Manage blog content, publication status, metadata, and sitemap entries.</span><small>Available <span aria-hidden="true">→</span></small></a>
                <a class="admin-module-card" href="{{ route('admin.articles.index') }}"><strong>Writer articles</strong><span>Assign content briefs, review submitted work, and approve articles.</span><small>Available <span aria-hidden="true">→</span></small></a>
                <a class="admin-module-card" href="{{ route('admin.writers.index') }}"><strong>Content team</strong><span>Create SEO manager and writer accounts and manage team roles.</span><small>Super administrator <span aria-hidden="true">→</span></small></a>
                <a class="admin-module-card" href="{{ route('admin.audit.index') }}"><strong>Security and audit</strong><span>Review account and access changes with actor, reason, and history.</span><small>Available <span aria-hidden="true">→</span></small></a>
                <div class="admin-module-card is-planned"><strong>Orders and verification</strong><span>Order lifecycle, publication delivery checks, deadlines, and disputes.</span><small>Planned phase</small></div>
                <a class="admin-module-card" href="{{ route('admin.payments.index') }}"><strong>Payments and payouts</strong><span>Gateway transactions, commissions, and publisher payout requests.</span><small>Available <span aria-hidden="true">→</span></small></a>
                <a class="admin-module-card" href="{{ route('admin.payments.settings.edit') }}"><strong>Payment settings</strong><span>Configure bank details, commissions, and Razorpay Route transfers.</span><small>Available <span aria-hidden="true">→</span></small></a>
                <a class="admin-module-card" href="{{ route('admin.seo.settings.edit') }}"><strong>SEO provider settings</strong><span>Configure encrypted Moz and Ahrefs credentials and test provider connectivity.</span><small>Available <span aria-hidden="true">→</span></small></a>
                <div class="admin-module-card is-planned"><strong>Support and reports</strong><span>Support tickets, operational reports, and exports.</span><small>Planned phase</small></div>
            </div>
        </section>
    </section>
@endsection
