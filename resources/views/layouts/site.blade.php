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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Sora:wght@500;600;700;800&display=swap" rel="stylesheet">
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
    $industryPages = config('industries', []);
    $industryDefinitions = array_map(
        fn ($slug, $industry) => [$industry['label'], $slug],
        array_keys($industryPages),
        array_values($industryPages),
    );
    $industryCounts = \App\Models\WebsiteCategory::query()
        ->withCount(['websites' => fn ($query) => $query->approved()])
        ->whereIn('slug', array_column($industryDefinitions, 1))
        ->pluck('websites_count', 'slug')
        ->all();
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
                <a class="brand" href="{{ route('home') }}"><img class="reference-logo" src="{{ asset('images/linkmetrics-logo.svg') }}" alt="LinkMetrics"></a>
                <button class="nav-toggle" type="button" aria-label="Toggle navigation" aria-expanded="false" aria-controls="site-navigation" data-nav-toggle>
                    <span></span><span></span><span></span>
                </button>
                <nav class="site-nav-links" id="site-navigation" data-nav-menu aria-label="Main menu">
                    <div class="nav-primary">
                        <a @class(['is-current' => request()->routeIs('home')]) href="{{ route('home') }}">Home</a>
                        <a href="{{ route('about-us') }}">About Us</a>
                        <div class="nav-dropdown">
                            <button class="nav-dropdown-toggle" type="button" aria-expanded="false" aria-controls="services-menu" data-dropdown-toggle>Services <span class="nav-caret" aria-hidden="true"></span></button>
                            <div class="nav-dropdown-menu" id="services-menu">
                                <a href="{{ route('link-marketplace') }}">Link Marketplace</a>
                                <a href="{{ route('guest-post-service') }}">Guest Posts</a>
                                <a href="{{ route('niche-edits') }}">Niche Edits</a>
                                <a href="{{ route('pr-website') }}">PR Websites</a>
                                <a href="{{ route('pr-package') }}">PR Packages</a>
                                <a href="{{ route('seo-service') }}">SEO Services</a>
                                <a href="{{ route('app-development-service') }}">App Development</a>
                                <a href="{{ route('content-writing') }}">Content Writing</a>
                            </div>
                        </div>
                        <div class="nav-dropdown nav-industries">
                            <button class="nav-dropdown-toggle" type="button" aria-expanded="false" aria-controls="industries-menu" data-dropdown-toggle>Industries <span class="nav-caret" aria-hidden="true"></span></button>
                            <div class="nav-dropdown-menu nav-dropdown-menu-industries" id="industries-menu">
                                <h2>Browse websites by niche</h2>
                                <div class="industry-grid">
                                    @foreach ($industryDefinitions as [$label, $category])
                                        <a href="{{ route('industries.'.$category) }}">
                                            <strong>{{ $label }}</strong>
                                            <small>{{ $industryCounts[$category] ?? 0 }} {{ ((int) ($industryCounts[$category] ?? 0)) === 1 ? 'site' : 'sites' }}</small>
                                        </a>
                                    @endforeach
                                    <a href="{{ route('niche-edits') }}">
                                        <strong>Niche Edits</strong>
                                        <small>Link insertion service</small>
                                    </a>
                                </div>
                            </div>
                        </div>
                        <a @class(['is-current' => request()->routeIs('blog.*')]) href="{{ route('blog.index') }}">Blog</a>
                        <a href="{{ route('contact-us') }}">Contact Us</a>
                    </div>
                    <div class="nav-actions">
                        <a class="header-search" href="{{ route('marketplace.index') }}" aria-label="Search"><span aria-hidden="true">⌕</span></a>
                        @auth
                            <a class="nav-login" href="{{ route('dashboard') }}">Dashboard</a>
                        @else
                            <a class="nav-login btn nav-cta" href="{{ route('login') }}">Log In</a>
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

        <footer class="reference-footer">
            <div class="container reference-footer-grid">
                <div class="reference-footer-brand">
                    <a class="brand" href="{{ route('home') }}"><img class="reference-logo" src="{{ asset('images/linkmetrics-logo.svg') }}" alt="LinkMetrics"></a>
                    <p>A marketplace connecting advertisers with independent publishers. Browse listings, compare service details, and manage publishing orders in one place.</p>
                </div>
                <nav aria-label="Company footer links"><h2>Company</h2><a href="{{ route('about-us') }}">About Us</a><a href="{{ route('link-marketplace') }}">Marketplace</a><a href="{{ route('blog.index') }}">Blog</a><a href="{{ route('contact-us') }}">Contact Us</a><a href="{{ route('register', ['role' => 'publisher']) }}">Become a Publisher</a><a href="{{ route('login') }}">Log In</a></nav>
                <nav aria-label="Services footer links"><h2>Services</h2><a href="{{ route('guest-post-service') }}">Guest Posts</a><a href="{{ route('niche-edits') }}">Niche Edits</a><a href="{{ route('pr-website') }}">PR Websites</a><a href="{{ route('pr-package') }}">PR Packages</a><a href="{{ route('seo-service') }}">SEO Services</a><a href="{{ route('app-development-service') }}">App Development</a><a href="{{ route('content-writing') }}">Content Writing</a></nav>
                <nav aria-label="Top niches footer links"><h2>Top Niches</h2><a href="{{ route('marketplace.index', ['category' => 'business']) }}">Business</a><a href="{{ route('marketplace.index', ['category' => 'technology']) }}">Technology</a><a href="{{ route('marketplace.index', ['category' => 'finance']) }}">Finance</a><a href="{{ route('marketplace.index', ['category' => 'health-wellness']) }}">Health</a><a href="{{ route('marketplace.index', ['category' => 'gaming']) }}">gaming</a><a href="{{ route('marketplace.index', ['category' => 'crypto']) }}">Crypto</a><a href="{{ route('marketplace.index', ['category' => 'travel']) }}">Travel</a></nav>
            </div>
            <div class="container reference-footer-bottom">
                <p>© {{ now()->year }} LinkMetrics · linkmetrics.io — Guest Post &amp; PR Marketplace · <a href="https://asthatechnologies.org/" target="_blank" rel="noopener noreferrer">Powered by Astha AI Solutions</a></p>
                <nav aria-label="Legal footer links"><a href="{{ route('terms') }}">Terms &amp; Conditions</a><span>·</span><a href="{{ route('privacy') }}">Privacy Policy</a><span>·</span><a href="{{ route('refund-policy') }}">Refund Policy</a><span>·</span><a href="{{ route('cookie-policy') }}">GDPR Compliance</a></nav>
            </div>
        </footer>
    @endif
    @stack('scripts')
</body>
</html>
