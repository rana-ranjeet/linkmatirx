@extends('layouts.site')

@section('title', $user->name.' · User details')

@section('content')
    <section class="admin-user-detail-page">
        <div class="admin-user-detail-heading">
            <div>
                <a class="back-link" href="{{ route('admin.users.index') }}">&larr; Users and roles</a>
                <p class="eyebrow">User account</p>
                <h1>{{ $user->name }}</h1>
                <p>{{ $user->email }}</p>
            </div>
            <div class="admin-user-detail-badges">
                <span class="status-badge {{ $user->is_suspended ? 'status-rejected' : 'status-approved' }}">{{ $user->is_suspended ? 'Suspended' : 'Active' }}</span>
                <span class="status-badge status-unavailable">{{ str($user->role->value)->headline() }}</span>
            </div>
        </div>

        <div class="admin-stat-grid admin-user-detail-stats" aria-label="User activity summary">
            <article class="admin-stat-card"><div class="admin-stat-top"><span>Live websites</span><span class="admin-stat-icon" aria-hidden="true">✓</span></div><strong>{{ number_format($websiteCounts['live']) }}</strong><small>Approved, active and verified</small></article>
            <article class="admin-stat-card"><div class="admin-stat-top"><span>Total websites</span><span class="admin-stat-icon" aria-hidden="true">▤</span></div><strong>{{ number_format($websiteCounts['total']) }}</strong><small>{{ $websiteCounts['pending'] }} pending · {{ $websiteCounts['rejected'] }} rejected · {{ $websiteCounts['paused'] }} paused</small></article>
            <article class="admin-stat-card"><div class="admin-stat-top"><span>Orders</span><span class="admin-stat-icon" aria-hidden="true">⇄</span></div><strong>{{ number_format($orderCounts['total']) }}</strong><small>{{ $orderCounts['paid'] }} paid · {{ $orderCounts['completed'] }} completed</small></article>
            <article class="admin-stat-card"><div class="admin-stat-top"><span>Messages</span><span class="admin-stat-icon" aria-hidden="true">✉</span></div><strong>{{ number_format($sentMessagesCount + $receivedMessagesCount) }}</strong><small>{{ $unreadMessagesCount }} unread received</small></article>
        </div>

        <div class="admin-user-detail-grid">
            <section class="admin-dashboard-panel admin-user-detail-card">
                <div class="admin-panel-heading"><div><p class="eyebrow">Account</p><h2>Profile information</h2></div></div>
                <dl class="admin-user-info-list">
                    <div><dt>Name</dt><dd>{{ $user->name }}</dd></div>
                    <div><dt>Email</dt><dd>{{ $user->email }}</dd></div>
                    <div><dt>Email verified</dt><dd>{{ $user->hasVerifiedEmail() ? 'Yes · '.$user->email_verified_at->format('M j, Y') : 'No' }}</dd></div>
                    <div><dt>Role</dt><dd>{{ str($user->role->value)->headline() }}</dd></div>
                    <div><dt>Account status</dt><dd>{{ $user->is_suspended ? 'Suspended' : 'Active' }}</dd></div>
                    <div><dt>Joined</dt><dd>{{ $user->created_at->format('M j, Y g:i A') }}</dd></div>
                    <div><dt>Last profile update</dt><dd>{{ $user->updated_at->diffForHumans() }}</dd></div>
                    <div><dt>Order email notifications</dt><dd>{{ $user->email_order_messages ? 'Enabled' : 'Disabled' }}</dd></div>
                </dl>
            </section>

            <section class="admin-dashboard-panel admin-user-detail-card">
                <div class="admin-panel-heading"><div><p class="eyebrow">Profile details</p><h2>{{ $user->role === \App\Enums\UserRole::Publisher ? 'Publisher information' : 'Buyer information' }}</h2></div></div>
                @if ($user->publisherProfile)
                    @php
                        $profile = $user->publisherProfile;
                    @endphp
                    <dl class="admin-user-info-list">
                        <div><dt>Business name</dt><dd>{{ $profile->business_name ?: 'Not provided' }}</dd></div>
                        <div><dt>Business type</dt><dd>{{ $profile->business_type ? str($profile->business_type)->headline() : 'Not provided' }}</dd></div>
                        <div><dt>Country / currency</dt><dd>{{ $profile->country_code ?: '—' }} / {{ $profile->currency ?: '—' }}</dd></div>
                        <div><dt>Phone</dt><dd>{{ $profile->phone ?: 'Not provided' }}</dd></div>
                        <div><dt>Reported number of sites</dt><dd>{{ $profile->number_of_sites ?? 'Not provided' }}</dd></div>
                        <div><dt>Owns submitted sites</dt><dd>{{ $profile->owns_sites ? str($profile->owns_sites)->headline() : 'Not provided' }}</dd></div>
                        <div><dt>Do-follow links</dt><dd>{{ $profile->do_follow_links ? str($profile->do_follow_links)->headline() : 'Not provided' }}</dd></div>
                        <div><dt>Already selling articles</dt><dd>{{ $profile->already_selling_articles ? str($profile->already_selling_articles)->headline() : 'Not provided' }}</dd></div>
                        <div><dt>Payout details</dt><dd>{{ $profile->payout_bank_name && $profile->payout_account_number ? 'Configured (account details hidden)' : 'Not configured' }}</dd></div>
                    </dl>
                @elseif ($user->advertiserProfile)
                    @php
                        $profile = $user->advertiserProfile;
                    @endphp
                    <dl class="admin-user-info-list">
                        <div><dt>Company</dt><dd>{{ $profile->company_name ?: 'Not provided' }}</dd></div>
                        <div><dt>Business type</dt><dd>{{ $profile->business_type ? str($profile->business_type)->headline() : 'Not provided' }}</dd></div>
                        <div><dt>Country / currency</dt><dd>{{ $profile->country_code ?: '—' }} / {{ $profile->currency ?: '—' }}</dd></div>
                        <div><dt>Phone</dt><dd>{{ $profile->phone ?: 'Not provided' }}</dd></div>
                        <div><dt>Monthly budget</dt><dd>{{ $profile->monthly_budget ?: 'Not provided' }}</dd></div>
                    </dl>
                @else
                    <p class="admin-empty-note">No additional profile information has been provided.</p>
                @endif
                @if ($user->publisherProfile)
                    <p class="admin-user-privacy-note">Encrypted bank account and IFSC values are intentionally not displayed.</p>
                @endif
            </section>
        </div>

        @if ($user->role === \App\Enums\UserRole::Publisher)
            <section class="admin-dashboard-panel admin-user-table-panel">
                <div class="admin-panel-heading">
                    <div><p class="eyebrow">Publisher inventory</p><h2>Websites ({{ $websiteCounts['total'] }})</h2></div>
                </div>
                @if ($websites->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table listing-table align-middle">
                            <thead><tr><th>Website</th><th>Niche</th><th>Listing status</th><th>Ownership</th><th>Services / price</th><th>Added</th></tr></thead>
                            <tbody>
                                @foreach ($websites as $website)
                                    @php
                                        $isLive = $website->status === 'approved' && $website->is_active && ($website->verification_status === 'verified' || $website->verification_override_at !== null);
                                        $listingStatus = $website->status === 'approved' && ! $website->is_active ? 'Paused' : str($website->status)->headline();
                                    @endphp
                                    <tr>
                                        <td><strong>{{ $website->domain }}</strong><small>{{ $website->country_code ?: 'Country not set' }} · {{ $website->language_code ?: 'Language not set' }}</small></td>
                                        <td>{{ $website->category?->name ?? 'Uncategorized' }}</td>
                                        <td><span class="status-badge {{ $isLive ? 'status-approved' : ($website->status === 'rejected' ? 'status-rejected' : 'status-pending') }}">{{ $isLive ? 'Live' : $listingStatus }}</span></td>
                                        <td>{{ str($website->verification_status ?? 'pending')->replace('_', ' ')->headline() }}</td>
                                        <td>
                                            <small>{{ $website->guest_post_price_cents !== null ? 'Guest post: '.$website->currency.' '.number_format($website->guest_post_price_cents / 100, 2) : 'Guest post: —' }}</small>
                                            <small>{{ $website->link_insertion_price_cents !== null ? 'Link insertion: '.$website->currency.' '.number_format($website->link_insertion_price_cents / 100, 2) : 'Link insertion: —' }}</small>
                                        </td>
                                        <td>{{ $website->created_at->toDateString() }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="pagination-wrap">{{ $websites->links() }}</div>
                @else
                    <p class="admin-empty-note">This user has not submitted any websites.</p>
                @endif
            </section>
        @endif

        <section class="admin-dashboard-panel admin-user-table-panel">
            <div class="admin-panel-heading"><div><p class="eyebrow">Marketplace activity</p><h2>Orders ({{ $orderCounts['total'] }})</h2></div></div>
            @if ($orders->isNotEmpty())
                <div class="table-responsive">
                    <table class="table listing-table align-middle">
                        <thead><tr><th>Order</th><th>Website</th><th>Buyer</th><th>Publisher</th><th>Amount</th><th>Status</th><th>Messages</th><th>Created</th></tr></thead>
                        <tbody>
                            @foreach ($orders as $order)
                                <tr>
                                    <td>#{{ $order->id }}<small>{{ str($order->service)->replace('_', ' ')->headline() }}</small></td>
                                    <td>{{ $order->website->domain }}</td>
                                    <td>{{ $order->advertiser->name }}</td>
                                    <td>{{ $order->publisher->name }}</td>
                                    <td>{{ $order->currency }} {{ number_format($order->amount_cents / 100, 2) }}</td>
                                    <td>{{ str($order->status)->headline() }}</td>
                                    <td>{{ $order->messages_count }}</td>
                                    <td>{{ $order->created_at->toDateString() }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="pagination-wrap">{{ $orders->links() }}</div>
            @else
                <p class="admin-empty-note">No orders are associated with this user.</p>
            @endif
        </section>

        <div class="admin-user-detail-grid">
            <section class="admin-dashboard-panel admin-user-detail-card">
                <div class="admin-panel-heading"><div><p class="eyebrow">Communication</p><h2>Messages and saved sites</h2></div></div>
                <dl class="admin-user-info-list">
                    <div><dt>Messages sent</dt><dd>{{ number_format($sentMessagesCount) }}</dd></div>
                    <div><dt>Messages received</dt><dd>{{ number_format($receivedMessagesCount) }}</dd></div>
                    <div><dt>Unread received</dt><dd>{{ number_format($unreadMessagesCount) }}</dd></div>
                    <div><dt>Saved websites</dt><dd>{{ number_format($favoritesCount) }}</dd></div>
                    <div><dt>Recent in-app alerts</dt><dd>{{ number_format($user->notifications()->count()) }}</dd></div>
                </dl>
            </section>
            <section class="admin-dashboard-panel admin-user-detail-card">
                <div class="admin-panel-heading"><div><p class="eyebrow">Support</p><h2>Recent support requests</h2></div></div>
                @if ($supportRequests->isNotEmpty())
                    <div class="admin-user-activity-list">
                        @foreach ($supportRequests as $supportRequest)
                            <article><div><strong>{{ $supportRequest->subject }}</strong><span>{{ str($supportRequest->status)->headline() }} · {{ $supportRequest->created_at->format('M j, Y') }}</span></div><p>{{ str($supportRequest->message)->limit(180) }}</p></article>
                        @endforeach
                    </div>
                @else
                    <p class="admin-empty-note">No support requests found.</p>
                @endif
            </section>
        </div>

        <section class="admin-dashboard-panel admin-user-table-panel">
            <div class="admin-panel-heading"><div><p class="eyebrow">Authorized admin view</p><h2>Recent order messages</h2></div></div>
            @if ($recentMessages->isNotEmpty())
                <div class="admin-user-activity-list">
                    @foreach ($recentMessages as $message)
                        <article>
                            <div>
                                <strong>Order #{{ $message->order_id }} · {{ $message->order->website->domain }}</strong>
                                <span>{{ $message->sender->name }} to {{ $message->recipient->name }} · {{ $message->created_at->format('M j, Y g:i A') }}{{ $message->read_at ? ' · Read' : ' · Unread' }}</span>
                            </div>
                            @if ($message->body)
                                <p>{{ str($message->body)->limit(240) }}</p>
                            @endif
                            @if ($message->attachment_name)
                                <small>Attachment: {{ $message->attachment_name }}</small>
                            @endif
                        </article>
                    @endforeach
                </div>
            @else
                <p class="admin-empty-note">No order messages found.</p>
            @endif
        </section>

        @if ($articles->isNotEmpty())
            <section class="admin-dashboard-panel admin-user-table-panel">
                <div class="admin-panel-heading"><div><p class="eyebrow">Content</p><h2>Articles authored or assigned</h2></div></div>
                <div class="admin-user-activity-list">
                    @foreach ($articles as $article)
                        <article><div><strong>{{ $article->title }}</strong><span>{{ str($article->status)->replace('_', ' ')->headline() }} · {{ $article->category?->name ?? 'Uncategorized' }} · {{ $article->updated_at->format('M j, Y') }}</span></div><small>{{ $article->author_id === $user->id ? 'Author' : 'Assigned writer' }}</small></article>
                    @endforeach
                </div>
            </section>
        @endif

        <section class="admin-dashboard-panel admin-user-table-panel">
            <div class="admin-panel-heading"><div><p class="eyebrow">Account governance</p><h2>Recent admin history</h2></div></div>
            @if ($auditHistory->isNotEmpty())
                <div class="admin-user-activity-list">
                    @foreach ($auditHistory as $entry)
                        <article>
                            <div><strong>{{ str($entry->action)->replace('_', ' ')->headline() }}</strong><span>{{ $entry->actor_name ?? 'Former administrator' }} · {{ \Illuminate\Support\Carbon::parse($entry->created_at)->format('M j, Y g:i A') }}</span></div>
                            <p>{{ $entry->reason }}</p>
                        </article>
                    @endforeach
                </div>
            @else
                <p class="admin-empty-note">No administrator actions have been recorded for this account.</p>
            @endif
        </section>
    </section>
@endsection
