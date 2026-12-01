<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php
        $defaultMetaDescription = 'Discover vetted publisher websites and build better partnerships with LINKMETRICS.';
        $seoTitle = html_entity_decode(trim($__env->yieldContent('title', 'SEO publishing marketplace')), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $seoDescription = html_entity_decode(trim($__env->yieldContent('meta_description', $defaultMetaDescription)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $ogTitle = html_entity_decode(trim($__env->yieldContent('og_title', $seoTitle)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $ogDescription = html_entity_decode(trim($__env->yieldContent('og_description', $seoDescription)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $canonicalUrl = trim($__env->yieldContent('canonical_url', url()->current()));
    @endphp
    <meta name="description" content="{{ $seoDescription }}">
    <meta name="robots" content="{{ trim($__env->yieldContent('meta_robots', 'index,follow')) }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    <meta property="og:type" content="{{ trim($__env->yieldContent('og_type', 'website')) }}">
    <meta property="og:title" content="{{ $ogTitle }}">
    <meta property="og:description" content="{{ $ogDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <title>{{ $seoTitle }} | {{ config('app.name', 'LINKMETRICS') }}</title>
    @stack('head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
@php
    $isPublisherWorkspace = auth()->check()
        && auth()->user()->role === \App\Enums\UserRole::Publisher
        && (request()->routeIs('publisher.*') || request()->routeIs('profile.edit', 'profile.update', 'profile.destroy'));
    $isAdvertiserWorkspace = auth()->check()
        && auth()->user()->role === \App\Enums\UserRole::Advertiser
        && (request()->routeIs('advertiser.*', 'profile.edit', 'profile.update', 'profile.destroy'));
    $isAdminWorkspace = auth()->check()
        && auth()->user()->role->isSuperAdmin()
        && request()->routeIs('admin.*');
@endphp
<body @class(['publisher-workspace-page' => $isPublisherWorkspace || $isAdvertiserWorkspace || $isAdminWorkspace])>
    @if ($isPublisherWorkspace || $isAdvertiserWorkspace || $isAdminWorkspace)
        <div class="publisher-workspace">
            <aside class="publisher-sidebar" aria-label="{{ $isAdminWorkspace ? 'Admin workspace' : ($isAdvertiserWorkspace ? 'Buyer workspace' : 'Publisher workspace') }} navigation">
                @if ($isAdminWorkspace)
                    <a class="publisher-sidebar-brand" href="{{ route('admin.dashboard') }}"><img class="publisher-brand-mark" src="{{ asset('images/linkvio-logo.jpg') }}" alt="" style="width: 36px; height: 36px; flex: 0 0 36px; object-fit: contain;"><span>LINKMETRICS</span></a>
                    <nav class="publisher-sidebar-nav">
                        <a @class(['is-current' => request()->routeIs('admin.dashboard')]) href="{{ route('admin.dashboard') }}"><span aria-hidden="true">⌂</span>Dashboard</a>
                        <a @class(['is-current' => request()->routeIs('admin.websites.*')]) href="{{ route('admin.websites.index') }}"><span aria-hidden="true">▤</span>Website reviews</a>
                        <a @class(['is-current' => request()->routeIs('admin.publisher-qr-codes.*')]) href="{{ route('admin.publisher-qr-codes.index') }}"><span aria-hidden="true">▦</span>Publisher QR codes</a>
                        <a @class(['is-current' => request()->routeIs('admin.users.*')]) href="{{ route('admin.users.index') }}"><span aria-hidden="true">♙</span>Users and roles</a>
                        <a @class(['is-current' => request()->routeIs('admin.blog.*')]) href="{{ route('admin.blog.index') }}"><span aria-hidden="true">▧</span>Blog and CMS</a>
                        <a @class(['is-current' => request()->routeIs('admin.articles.*')]) href="{{ route('admin.articles.index') }}"><span aria-hidden="true">▤</span>Writer articles</a>
                        <a @class(['is-current' => request()->routeIs('admin.writers.*')]) href="{{ route('admin.writers.index') }}"><span aria-hidden="true">♧</span>Content team</a>
                        <a @class(['is-current' => request()->routeIs('admin.audit.*')]) href="{{ route('admin.audit.index') }}"><span aria-hidden="true">◷</span>Audit log</a>
                    </nav>
                @else
                    @if ($isAdvertiserWorkspace)
                        <a class="publisher-sidebar-brand" href="{{ route('advertiser.dashboard') }}"><img class="publisher-brand-mark" src="{{ asset('images/linkvio-logo.jpg') }}" alt="" style="width: 36px; height: 36px; flex: 0 0 36px; object-fit: contain;"><span>LINKMETRICS</span></a>
                        <nav class="publisher-sidebar-nav">
                            <a @class(['is-current' => request()->routeIs('advertiser.dashboard')]) href="{{ route('advertiser.dashboard') }}"><span aria-hidden="true">⌂</span>Dashboard</a>
                            <a @class(['is-current' => request()->routeIs('marketplace.*')]) href="{{ route('marketplace.index') }}"><span aria-hidden="true">◎</span>Browse publishers</a>
                            <a @class(['is-current' => request()->routeIs('advertiser.orders.*')]) href="{{ route('advertiser.orders.index') }}"><span aria-hidden="true">✉</span>My orders</a>
                            <a @class(['is-current' => request()->routeIs('advertiser.favorites.*')]) href="{{ route('advertiser.favorites.index') }}"><span aria-hidden="true">♡</span>Saved websites</a>
                            <a @class(['is-current' => request()->routeIs('profile.edit')]) href="{{ route('profile.edit') }}"><span aria-hidden="true">⚙</span>Settings</a>
                            <a href="{{ route('faqs') }}"><span aria-hidden="true">?</span>Help center</a>
                        </nav>
                    @else
                        <a class="publisher-sidebar-brand" href="{{ route('publisher.dashboard') }}"><img class="publisher-brand-mark" src="{{ asset('images/linkvio-logo.jpg') }}" alt="" style="width: 36px; height: 36px; flex: 0 0 36px; object-fit: contain;"><span>LINKMETRICS</span></a>
                        <nav class="publisher-sidebar-nav">
                            <a @class(['is-current' => request()->routeIs('publisher.dashboard')]) href="{{ route('publisher.dashboard') }}"><span aria-hidden="true">⌂</span>Dashboard</a>
                            <a @class(['is-current' => request()->routeIs('publisher.orders.*')]) href="{{ route('publisher.orders.index') }}"><span aria-hidden="true">✉</span>Orders &amp; messages</a>
                            <a @class(['is-current' => request()->routeIs('publisher.websites.*')]) href="{{ route('publisher.websites.index') }}"><span aria-hidden="true">▤</span>View all websites</a>
                            <a href="{{ route('publisher.dashboard') }}#earnings-and-payouts"><span aria-hidden="true">＄</span>Payouts</a>
                            <a @class(['is-current' => request()->routeIs('publisher.support.*')]) href="{{ route('publisher.support.index') }}"><span aria-hidden="true">☏</span>Support</a>
                            <a @class(['is-current' => request()->routeIs('profile.edit')]) href="{{ route('profile.edit') }}"><span aria-hidden="true">⚙</span>Settings</a>
                            <a href="{{ route('faqs') }}"><span aria-hidden="true">?</span>FAQ</a>
                        </nav>
                    @endif
                @endif
                <div class="publisher-sidebar-bottom">
                    <a href="{{ route('marketplace.index') }}"><span aria-hidden="true">⇄</span>{{ $isAdminWorkspace ? 'View marketplace' : ($isAdvertiserWorkspace ? 'Browse marketplace' : 'Switch to marketplace') }}</a>
                    @if ($isPublisherWorkspace || $isAdvertiserWorkspace)
                        <form method="POST" action="{{ route('profile.switch-role') }}" onsubmit="return confirm('Switch account type? Your existing profile, websites, and orders will be kept.')">
                            @csrf
                            <button type="submit"><span aria-hidden="true">⇄</span>Switch to {{ $isPublisherWorkspace ? 'buyer' : 'publisher' }}</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit"><span aria-hidden="true">↪</span>Sign out</button>
                    </form>
                </div>
            </aside>
            <div class="publisher-workspace-main">
                <header class="publisher-topbar">
                    <span>{{ $isAdminWorkspace ? 'Admin workspace' : ($isAdvertiserWorkspace ? 'Buyer workspace' : 'Publisher workspace') }}</span>
                    <a href="{{ route('profile.edit') }}">{{ auth()->user()->name }} <span aria-hidden="true">⌄</span></a>
                </header>
                @if (session('status'))
                    <div class="publisher-flash"><div class="alert alert-success mb-0">{{ session('status') }}</div></div>
                @endif
                @if (session('error'))
                    <div class="publisher-flash"><div class="alert alert-danger mb-0" role="alert">{{ session('error') }}</div></div>
                @endif
                <main class="publisher-workspace-content">
                    @yield('content')
                </main>
            </div>
        </div>
    @else
        <header class="site-header">
            <div class="container site-nav">
                <a class="brand" href="{{ route('home') }}"><img class="brand-mark" src="{{ asset('images/linkvio-logo.jpg') }}" alt=""> LINKMETRICS</a>
                <button class="nav-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false" aria-controls="site-navigation" data-nav-toggle>
                    <span></span><span></span><span></span>
                </button>
                <nav class="site-nav-links" id="site-navigation" data-nav-menu aria-label="Main navigation">
                    <div class="nav-primary">
                        <a @class(['is-current' => request()->routeIs('home')]) href="{{ route('home') }}">Home</a>
                        <a @class(['is-current' => request()->routeIs('marketplace.*')]) href="{{ route('marketplace.index') }}">Marketplace</a>
                        <div class="nav-dropdown">
                            <button class="nav-dropdown-toggle" type="button" aria-expanded="false" aria-controls="solutions-menu" data-dropdown-toggle>Solutions <span class="nav-caret" aria-hidden="true"></span></button>
                            <div class="nav-dropdown-menu" id="solutions-menu">
                                <a href="{{ route('register', ['role' => 'advertiser']) }}">For advertisers</a>
                                <a href="{{ route('register', ['role' => 'publisher']) }}">For publishers</a>
                                <a @class(['is-current' => request()->routeIs('how-it-works')]) href="{{ route('how-it-works') }}">How it works</a>
                                @guest<a href="{{ route('register') }}">Campaign workspace</a>@else<a href="{{ route('dashboard') }}">Campaign workspace</a>@endguest
                            </div>
                        </div>
                        <div class="nav-dropdown nav-resources">
                            <button class="nav-dropdown-toggle" type="button" aria-expanded="false" aria-controls="resources-menu" data-dropdown-toggle>Resources <span class="nav-caret" aria-hidden="true"></span></button>
                            <div class="nav-dropdown-menu nav-dropdown-menu-right" id="resources-menu">
                                <a @class(['is-current' => request()->routeIs('blog.*')]) href="{{ route('blog.index') }}">Blog</a>
                                <a @class(['is-current' => request()->routeIs('about')]) href="{{ route('about') }}">About LINKMETRICS</a>
                                <a @class(['is-current' => request()->routeIs('faqs')]) href="{{ route('faqs') }}">Help center</a>
                                <a @class(['is-current' => request()->routeIs('contact')]) href="{{ route('contact') }}">Contact</a>
                            </div>
                        </div>
                        <a @class(['is-current' => request()->routeIs('pricing')]) href="{{ route('pricing') }}">Pricing</a>
                    </div>
                    <div class="nav-actions">
                        @auth
                            <a class="nav-login" href="{{ route('dashboard') }}">Dashboard</a>
                            @if (auth()->user()->role === \App\Enums\UserRole::Advertiser)
                                <a class="nav-login" href="{{ route('advertiser.orders.index') }}">My orders</a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}" class="nav-logout">
                                @csrf
                                <button type="submit">Log out</button>
                            </form>
                        @else
                            <a class="nav-login" href="{{ route('login') }}">Sign in</a>
                            <a class="btn nav-cta" href="{{ route('register') }}">Sign up <span aria-hidden="true">&rarr;</span></a>
                        @endauth
                    </div>
                </nav>
            </div>
        </header>

        @if (session('status'))
            <div class="container mt-3"><div class="alert alert-success mb-0">{{ session('status') }}</div></div>
        @endif
        @if (session('error'))
            <div class="container mt-3"><div class="alert alert-danger mb-0" role="alert">{{ session('error') }}</div></div>
        @endif

        <main>
            @yield('content')
        </main>

        <footer class="site-footer">
            <div class="container footer-inner">
                <a class="brand brand-footer" href="{{ route('home') }}"><img class="brand-mark" src="{{ asset('images/linkvio-logo.jpg') }}" alt=""> LINKMETRICS</a>
                <p>Thoughtful connections between brands and publishers.</p>
                <nav class="footer-links" aria-label="Footer navigation">
                    <a href="{{ route('about') }}">About</a>
                    <a href="{{ route('contact') }}">Contact</a>
                    <a href="{{ route('blog.index') }}">Blog</a>
                    <a href="{{ route('privacy') }}">Privacy</a>
                    <a href="{{ route('disclaimer') }}">Disclaimer</a>
                    <a href="{{ route('terms') }}">Terms</a>
                    <a href="{{ route('refund-policy') }}">Refunds</a>
                    <a href="{{ route('cookie-policy') }}">Cookies</a>
                </nav>
                <span>&copy; {{ now()->year }} LINKMETRICS</span>
            </div>
        </footer>
    @endif
    @stack('scripts')
</body>
</html>
