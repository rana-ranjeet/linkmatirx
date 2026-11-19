@extends('layouts.site')

@section('title', $isPublisher ? 'Orders and messages' : 'My orders')

@section('content')
    <section class="orders-page">
        <div class="orders-heading">
            <div>
                <p class="eyebrow">{{ $isPublisher ? 'Publisher workspace' : 'Buyer workspace' }}</p>
                <h1>{{ $isPublisher ? 'Orders & messages' : 'My orders' }}</h1>
                <p>Keep every publishing conversation connected to its order.</p>
            </div>
            <div class="orders-unread-summary">
                <strong>{{ number_format($unreadTotal) }}</strong>
                <span>unread {{ \Illuminate\Support\Str::plural('message', $unreadTotal) }}</span>
            </div>
        </div>

        @if ($notifications->isNotEmpty())
            <section class="order-notifications" aria-label="Recent order message notifications">
                <h2>Recent message alerts</h2>
                @foreach ($notifications as $notification)
                    @php
                        $alert = $notification->data;
                    @endphp
                    <form method="POST" action="{{ route('order-messages.notifications.open', $notification->id) }}" class="order-notification-row">
                        @csrf
                        <button type="submit" @class(['is-unread' => $notification->unread()])>
                            <span class="notification-dot" aria-hidden="true"></span>
                            <span><strong>{{ $alert['sender_name'] ?? 'Order participant' }}</strong> · {{ $alert['excerpt'] ?? 'New order message' }}<small>{{ $alert['website_domain'] ?? 'Order #'.($alert['order_id'] ?? '') }} · {{ $notification->created_at->diffForHumans() }}</small></span>
                            <span aria-hidden="true">→</span>
                        </button>
                    </form>
                @endforeach
            </section>
        @endif

        @if ($orders->isEmpty())
            <div class="orders-empty">
                <span aria-hidden="true">✉</span>
                <h2>No orders yet</h2>
                <p>When an order is placed, you can coordinate its publishing details here.</p>
                @unless ($isPublisher)
                    <a class="btn btn-primary" href="{{ route('marketplace.index') }}">Browse publishers</a>
                @endunless
            </div>
        @else
            <div class="orders-list">
                @foreach ($orders as $order)
                    @php
                        $otherParty = $isPublisher ? $order->advertiser : $order->publisher;
                        $showRoute = $isPublisher ? 'publisher.orders.show' : 'advertiser.orders.show';
                    @endphp
                    <a class="order-list-card" href="{{ route($showRoute, $order) }}">
                        <span class="order-domain-avatar" aria-hidden="true">{{ strtoupper(substr($order->website->domain, 0, 1)) }}</span>
                        <span class="order-list-main">
                            <strong>{{ $order->website->domain }}</strong>
                            <span>Order #{{ $order->id }} · {{ str($order->service)->replace('_', ' ')->headline() }} · {{ $isPublisher ? 'Buyer' : 'Publisher' }}: {{ $otherParty->name }}</span>
                        </span>
                        <span class="order-list-status">{{ str($order->status)->headline() }}</span>
                        <span class="order-list-unread">
                            @if ($order->unread_messages_count > 0)
                                {{ $order->unread_messages_count }} new
                            @else
                                Open conversation
                            @endif
                        </span>
                        <span class="order-list-arrow" aria-hidden="true">→</span>
                    </a>
                @endforeach
            </div>
            {{ $orders->links() }}
        @endif
    </section>
@endsection
