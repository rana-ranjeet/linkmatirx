@extends('layouts.site')

@section('title', 'Buyer dashboard')

@section('content')
    <section class="publisher-dashboard buyer-dashboard">
        <div class="publisher-dashboard-heading">
            <div>
                <p class="eyebrow">Buyer workspace</p>
                <h1>Good {{ now()->hour < 12 ? 'morning' : (now()->hour < 18 ? 'afternoon' : 'evening') }}, {{ auth()->user()->name }}</h1>
                <p>Track your publishing orders and stay in touch with publishers.</p>
            </div>
            <div class="buyer-dashboard-actions">
                <a class="btn btn-outline-primary publisher-add-website" href="{{ route('marketplace.index', ['service' => 'guest_post']) }}">
                    <span aria-hidden="true">＋</span> Order a Guest Post
                </a>
                <a class="btn btn-primary publisher-add-website" href="{{ route('marketplace.index') }}">
                    <span aria-hidden="true">⌕</span> Browse publishers
                </a>
            </div>
        </div>

        <div class="publisher-stat-grid" aria-label="Buyer account summary">
            <article class="publisher-stat-card">
                <div class="publisher-stat-top"><span>Total orders</span><span class="publisher-stat-icon" aria-hidden="true">▤</span></div>
                <strong>{{ number_format($orderCount) }}</strong>
                <small>Guest post and link insertion orders</small>
            </article>
            <article class="publisher-stat-card">
                <div class="publisher-stat-top"><span>In progress</span><span class="publisher-stat-icon" aria-hidden="true">◷</span></div>
                <strong>{{ number_format($activeOrderCount) }}</strong>
                <small>Orders open for coordination</small>
            </article>
            <article class="publisher-stat-card">
                <div class="publisher-stat-top"><span>Unread messages</span><span class="publisher-stat-icon" aria-hidden="true">✉</span></div>
                <strong>{{ number_format($unreadOrderMessages) }}</strong>
                <small>New publisher replies</small>
            </article>
            <article class="publisher-stat-card">
                <div class="publisher-stat-top"><span>Saved websites</span><span class="publisher-stat-icon" aria-hidden="true">♡</span></div>
                <strong>{{ number_format($favoriteCount) }}</strong>
                <small>Publishers on your shortlist</small>
            </article>
        </div>

        <section class="publisher-dashboard-panel publisher-recent-panel" aria-labelledby="buyer-orders-title">
            <div class="publisher-panel-heading">
                <div>
                    <h2 id="buyer-orders-title">Your recent orders</h2>
                    <p>Open an order to review details and message its publisher.</p>
                </div>
                <a class="publisher-view-all" href="{{ route('advertiser.orders.index') }}">View all orders <span aria-hidden="true">→</span></a>
            </div>

            @if ($recentOrders->isNotEmpty())
                <div class="publisher-website-list buyer-order-list">
                    @foreach ($recentOrders as $order)
                        <article class="publisher-website-row buyer-order-row">
                            <div class="publisher-website-identity">
                                <span class="publisher-site-avatar" aria-hidden="true">{{ strtoupper(substr($order->website->domain, 0, 1)) }}</span>
                                <div>
                                    <a class="publisher-website-domain" href="{{ route('advertiser.orders.show', $order) }}">{{ $order->website->domain }}</a>
                                    <span>Order #{{ $order->id }} · {{ str($order->service)->replace('_', ' ')->headline() }}</span>
                                </div>
                            </div>
                            <div class="publisher-website-detail">
                                <span class="publisher-detail-label">Publisher</span>
                                <span>{{ $order->publisher->name }}</span>
                            </div>
                            <div class="publisher-website-detail">
                                <span class="publisher-detail-label">Order status</span>
                                <span class="publisher-pill {{ in_array($order->status, ['paid', 'completed'], true) ? 'publisher-pill-success' : 'publisher-pill-neutral' }}">
                                    <i aria-hidden="true"></i>{{ str($order->status)->headline() }}
                                </span>
                            </div>
                            <div class="publisher-website-detail publisher-website-updated">
                                <span class="publisher-detail-label">Last activity</span>
                                <span>{{ $order->updated_at->diffForHumans() }}</span>
                            </div>
                            <a class="publisher-row-action buyer-order-action" href="{{ route('advertiser.orders.show', $order) }}">
                                @if ($order->unread_messages_count > 0)
                                    {{ $order->unread_messages_count }} new <span aria-hidden="true">✉</span>
                                @else
                                    View chat <span aria-hidden="true">→</span>
                                @endif
                            </a>
                        </article>
                    @endforeach
                </div>
            @else
                <div class="publisher-dashboard-empty">
                    <span class="publisher-empty-icon" aria-hidden="true">◎</span>
                    <h3>Your next publishing order starts here</h3>
                    <p>Explore approved publisher websites, compare services, and start an order when you find the right fit.</p>
                    <a class="btn btn-primary" href="{{ route('marketplace.index') }}">Explore marketplace</a>
                </div>
            @endif
        </section>

        <section class="publisher-shortcuts buyer-shortcuts" aria-label="Buyer account shortcuts">
            <a class="publisher-shortcut-card" href="{{ route('advertiser.wallet.index') }}">
                <span class="publisher-shortcut-icon" aria-hidden="true">₹</span>
                <span><strong>Buyer wallet</strong><small>Add funds and manage your wallet transactions</small></span>
                <span class="publisher-shortcut-arrow" aria-hidden="true">→</span>
            </a>
            <a class="publisher-shortcut-card" href="{{ route('marketplace.index') }}">
                <span class="publisher-shortcut-icon" aria-hidden="true">◎</span>
                <span><strong>Browse publishers</strong><small>Find a website for your next campaign</small></span>
                <span class="publisher-shortcut-arrow" aria-hidden="true">→</span>
            </a>
            <a class="publisher-shortcut-card" href="{{ route('advertiser.favorites.index') }}">
                <span class="publisher-shortcut-icon" aria-hidden="true">♡</span>
                <span><strong>Saved websites</strong><small>{{ $favoriteCount }} {{ \Illuminate\Support\Str::plural('publisher', $favoriteCount) }} saved</small></span>
                <span class="publisher-shortcut-arrow" aria-hidden="true">→</span>
            </a>
            <a class="publisher-shortcut-card" href="{{ route('advertiser.orders.index') }}">
                <span class="publisher-shortcut-icon" aria-hidden="true">✉</span>
                <span><strong>Orders &amp; messages</strong><small>{{ $orderCount }} {{ \Illuminate\Support\Str::plural('order', $orderCount) }} · {{ $unreadOrderMessages }} unread</small></span>
                <span class="publisher-shortcut-arrow" aria-hidden="true">→</span>
            </a>
            <a class="publisher-shortcut-card" href="{{ route('profile.edit') }}">
                <span class="publisher-shortcut-icon" aria-hidden="true">⚙</span>
                <span><strong>Buyer profile</strong><small>Manage your account and notifications</small></span>
                <span class="publisher-shortcut-arrow" aria-hidden="true">→</span>
            </a>
        </section>
    </section>
@endsection
