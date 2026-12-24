@extends('layouts.site')

@section('title', 'Guest Post Service & Link Building Platform')
@section('meta_description', 'Buy guest posts & PR placements on 10,000+ human-verified websites. Compare DA, DR & traffic with escrow-safe payment on LinkMetrics.')

@push('head')
    <style>
        .home-listing-table-scroll { width: 100%; overflow-x: auto; border: 1px solid #e8e8ed; border-radius: 10px; background: #fff; -webkit-overflow-scrolling: touch; }
        .home-listing-table-scroll:focus-visible { outline: 3px solid rgb(113 56 232 / 25%); outline-offset: 3px; }
        .home-listing-table { width: 100%; min-width: 1300px; table-layout: fixed; border-collapse: separate; border-spacing: 0; color: #263440; font-size: .88rem; }
        .home-listing-table th, .home-listing-table td { border-right: 1px solid #ececf0; border-bottom: 1px solid #ececf0; padding: .8rem .65rem; text-align: center; vertical-align: middle; }
        .home-listing-table th:last-child, .home-listing-table td:last-child { border-right: 0; }
        .home-listing-table thead { background: linear-gradient(110deg, #7138E8 0%, #D33DE8 100%); }
        .home-listing-table thead th { height: 82px; border-bottom: 0; color: #fff; font-size: .84rem; font-weight: 720; line-height: 1.2; }
        .home-listing-table thead th:first-child { border-top-left-radius: 9px; text-align: left; padding-left: 1rem; }
        .home-listing-table thead th:last-child { border-top-right-radius: 9px; }
        .home-listing-table thead th > span:last-child:not(.home-listing-tool-badge) { display: block; }
        .home-listing-tool-badge { display: inline-flex; min-height: 20px; align-items: center; justify-content: center; margin-bottom: .35rem; border-radius: 5px; padding: .12rem .42rem; color: #e66c49; background: #fff; font-size: .62rem; font-weight: 800; letter-spacing: .01em; }
        .home-listing-tool-moz { color: #287fab; }
        .home-listing-tool-ahrefs { color: #d1842f; }
        .home-listing-table tbody tr { background: #fff; transition: background-color .16s ease; }
        .home-listing-table tbody tr:hover { background: #fbf9ff; }
        .home-listing-table tbody tr:last-child td { border-bottom: 0; }
        .home-listing-table th:first-child, .home-listing-table td:first-child { width: 245px; }
        .home-listing-table th:nth-child(2), .home-listing-table th:nth-child(3), .home-listing-table th:nth-child(4),
        .home-listing-table td:nth-child(2), .home-listing-table td:nth-child(3), .home-listing-table td:nth-child(4) { width: 82px; }
        .home-listing-table th:nth-child(5), .home-listing-table td:nth-child(5),
        .home-listing-table th:nth-child(6), .home-listing-table td:nth-child(6) { width: 120px; }
        .home-listing-table th:nth-child(7), .home-listing-table td:nth-child(7) { width: 175px; }
        .home-listing-table th:nth-child(8), .home-listing-table td:nth-child(8) { width: 110px; }
        .home-listing-table th:nth-child(9), .home-listing-table td:nth-child(9) { width: 105px; }
        .home-listing-table th:nth-child(10), .home-listing-table td:nth-child(10) { width: 140px; }
        .home-listing-identity { min-width: 245px; text-align: left !important; }
        .home-listing-domain { display: block; overflow: hidden; margin-bottom: .45rem; color: #172b36; font-size: .98rem; font-weight: 750; text-overflow: ellipsis; white-space: nowrap; }
        .home-listing-domain:hover { color: #7138E8; }
        .home-listing-category { display: inline-flex; max-width: 100%; margin-bottom: .5rem; border-radius: 999px; padding: .2rem .65rem; color: #28647d; background: #e2f3fc; font-size: .76rem; line-height: 1.4; }
        .home-listing-meta { display: flex; flex-wrap: wrap; align-items: center; gap: .4rem; }
        .home-listing-rules, .home-listing-language { display: inline-flex; min-height: 30px; align-items: center; gap: .3rem; border-radius: 999px; padding: .22rem .58rem; font-size: .74rem; white-space: nowrap; }
        .home-listing-rules { border: 1px solid #8a49e8; color: #7040c4; }
        .home-listing-rules:hover { color: #fff; background: #7138e8; }
        .home-listing-language { color: #455668; background: #f0f3f8; }
        .home-listing-score { --score-color: #f47b20; position: relative; display: inline-grid; width: 55px; height: 55px; place-items: center; border-radius: 50%; background: conic-gradient(var(--score-color) var(--score), #e8e9ed 0); }
        .home-listing-score::before { position: absolute; width: 42px; height: 42px; border-radius: 50%; background: #fff; content: ""; }
        .home-listing-score > span { position: relative; z-index: 1; color: #27313b; font-size: .88rem; font-weight: 750; }
        .home-listing-score-moz { --score-color: #14a4d5; }
        .home-listing-score-ahrefs { --score-color: #f47b20; }
        .home-listing-unavailable { color: #7d858e; font-size: .8rem; }
        .home-listing-traffic strong, .home-listing-price strong { color: #293744; font-size: .92rem; font-weight: 750; white-space: nowrap; }
        .home-listing-country-cell { text-align: left !important; }
        .home-listing-country { display: inline-flex; align-items: center; gap: .25rem; margin: .15rem .35rem .15rem 0; color: #3a4651; font-size: .8rem; white-space: nowrap; }
        .home-listing-link-type > span:first-child { display: block; color: #3b4853; font-size: .8rem; white-space: nowrap; }
        .home-listing-delivery { display: inline-flex; margin-top: .35rem; border-radius: 999px; padding: .18rem .52rem; color: #147552; background: #e7f8ef; font-size: .7rem; font-weight: 700; white-space: nowrap; }
        .home-listing-actions { display: flex; flex-direction: column; align-items: center; gap: .38rem; }
        .home-listing-button { display: inline-flex; width: 104px; min-height: 37px; align-items: center; justify-content: center; border-radius: 8px; padding: .4rem .45rem; color: #fff; background: linear-gradient(110deg, rgb(113, 56, 232) 0%, #753f7c 100%); font-size: .76rem; font-weight: 720; line-height: 1.15; transition: transform .16s ease, filter .16s ease; }
        .home-listing-button:hover { color: #fff; filter: brightness(1.06); transform: translateY(-1px); }
        .hero-art-dashboard { overflow: visible; animation: home-art-reveal .8s ease-out both; }
        .hero-dashboard-image { display: block; width: 100%; max-width: 650px; height: auto; object-fit: contain; transform-origin: center; animation: home-dashboard-glide 7s ease-in-out infinite; }
        .steps-grid > .step-card, .steps-grid > a.step-card { animation: home-card-enter .65s ease-out both; transition: box-shadow .22s ease, border-color .22s ease; }
        .steps-grid > .step-card:hover, .steps-grid > a.step-card:hover { border-color: #d7c6f7; box-shadow: 0 16px 36px rgb(44 30 80 / 11%); }
        .steps-grid > :nth-child(2) { animation-delay: .08s; }
        .steps-grid > :nth-child(3) { animation-delay: .16s; }
        .steps-grid > :nth-child(4) { animation-delay: .24s; }
        .steps-grid > :nth-child(5) { animation-delay: .32s; }
        .steps-grid > :nth-child(6) { animation-delay: .4s; }
        .home-marketplace-table-scroll, .empty-state, .section-space details { animation: home-card-enter .65s ease-out both; }
        .home-testimonial-rating { margin-bottom: .65rem; color: #e6a700; font-size: 1.15rem; letter-spacing: .12em; line-height: 1.2; }
        .home-testimonial-rating small { margin-left: .35rem; color: #667085; font-size: .78rem; letter-spacing: 0; }
        @keyframes home-art-reveal {
            from { opacity: 0; transform: translateY(16px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes home-card-enter {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes home-dashboard-glide {
            0%, 100% { transform: perspective(1200px) translate3d(-5px, 0, 0) rotateY(-1deg) rotateX(.4deg); }
            50% { transform: perspective(1200px) translate3d(5px, -8px, 0) rotateY(1deg) rotateX(-.4deg); }
        }
        .home-listing-scroll-hint { display: none; }
        @media (min-width: 1200px) {
            .home-marketplace-table-container { width: calc(100vw - 48px); max-width: 1680px; }
        }
        @media (max-width: 767px) {
            .home-listing-table-scroll { max-width: 100%; border-radius: 8px; }
            .home-listing-table { min-width: 1120px; }
            .home-listing-scroll-hint { display: block; position: sticky; left: 0; z-index: 4; width: 100%; padding: .48rem .75rem; color: #7040c4; background: #f7f2ff; border-bottom: 1px solid #ececf0; font-size: .72rem; font-weight: 700; text-align: left; }
            .home-listing-table th:first-child, .home-listing-table td:first-child { position: sticky; left: 0; z-index: 2; width: 190px; min-width: 190px; background: #fff; box-shadow: 8px 0 14px rgb(38 52 64 / 7%); }
            .home-listing-table thead th:first-child { z-index: 5; background: #7138e8; }
            .home-listing-table th, .home-listing-table td { padding-inline: .5rem; }
            .home-listing-domain { max-width: 170px; }
            .home-listing-meta { max-width: 170px; }
        }
        /* Reference Browse-by-Niche listing table */
        .browse-sec .container { max-width: 1240px; }
        .browse-sec .home-listing-table-scroll { width: 100%; overflow-x: auto; border: 1px solid #2c2c5e; border-radius: 14px; background: #fff; box-shadow: 0 24px 50px rgb(0 0 20 / 45%); }
        .browse-sec .home-listing-table { width: 100%; min-width: 1240px; table-layout: fixed; border-collapse: collapse; border-spacing: 0; }
        .browse-sec .home-listing-table th, .browse-sec .home-listing-table td { border: 0; border-top: 1px solid #e3e6f2; padding: 14px 6px; text-align: center; vertical-align: middle; }
        .browse-sec .home-listing-table th { height: 72px; border-top: 0; color: #fff; background: linear-gradient(90deg, #04043a, #00009e 55%, #000066); font-family: 'Sora', sans-serif; font-size: 12.5px; font-weight: 700; white-space: nowrap; }
        .browse-sec .home-listing-table th:first-child { width: 210px; text-align: left; padding-left: 18px; }
        .browse-sec .home-listing-table th:nth-child(n+2):nth-child(-n+6) { width: 72px; }
        .browse-sec .home-listing-table th:nth-child(7) { width: 110px; }
        .browse-sec .home-listing-table th:nth-child(8) { width: 170px; }
        .browse-sec .home-listing-table th:nth-child(9) { width: 92px; }
        .browse-sec .home-listing-table th:nth-child(10) { width: 180px; }
        .browse-sec .home-listing-table th:nth-child(11) { width: 80px; }
        .browse-sec .home-listing-table th:nth-child(12) { width: 120px; }
        .browse-sec .home-listing-table tbody tr:hover { background: #f7f8ff; }
        .browse-sec .home-listing-table tbody td { color: #101233; background: #fff; font-size: 14px; }
        .browse-sec .home-listing-table tbody td:first-child { text-align: left; padding-left: 18px; }
        .browse-sec .home-listing-tool-badge { display: block; width: fit-content; min-height: 0; margin: 0 auto 5px; border-radius: 5px; padding: 2px 8px; background: #fff; font-size: 9.5px; font-weight: 800; letter-spacing: .05em; }
        .browse-sec .home-listing-tool-moz { color: #0084ae; }
        .browse-sec .home-listing-tool-ahrefs { color: #e04e39; }
        .browse-sec .home-listing-domain { margin-bottom: 7px; color: #101233; font-family: 'Sora', sans-serif; font-size: 16.5px; }
        .browse-sec .home-listing-domain:hover { color: #00009e; }
        .browse-sec .home-listing-category { border-radius: 999px; padding: 3px 11px; color: #0084ae; background: #e3f2f8; font-size: 12px; font-weight: 800; }
        .browse-sec .home-listing-rules { border: 1.5px solid #c9b8f5; border-radius: 999px; padding: 4px 12px; color: #6d28d9; background: #fff; font-size: 12.5px; }
        .browse-sec .home-listing-language { color: #565b7d; background: transparent; font-size: 13px; }
        .browse-sec .home-listing-score { width: 52px; height: 52px; --score-color: #0084ae; }
        .browse-sec .home-listing-score::before { width: 38px; height: 38px; }
        .browse-sec .home-listing-score-ahrefs { --score-color: #e26b00; }
        .browse-sec .home-listing-score-spam { --score-color: #e30613; }
        .browse-sec .home-listing-score > span { font-family: 'Sora', sans-serif; font-size: 14px; }
        .browse-sec .home-listing-country-cell { font-size: 13.5px; font-weight: 700; line-height: 1.9; text-align: left !important; }
        .browse-sec .home-listing-country { margin-right: 3px; color: #101233; }
        .browse-sec .home-listing-link-type { color: #101233; font-size: 14px; font-weight: 700; }
        .browse-sec .home-listing-delivery { border-radius: 999px; color: #128a43; background: #e5f7ec; font-size: 12px; }
        .browse-sec .home-listing-accepted { min-width: 180px; }
        .browse-sec .home-listing-content-badge { display: inline-block; margin: 2px; border-radius: 6px; padding: 3px 6px; color: #2563eb; background: #eef4ff; font-size: 10.5px; }
        .browse-sec .home-listing-price strong { font-family: 'Sora', sans-serif; font-size: 19px; }
        .browse-sec .home-listing-actions { display: block; }
        .browse-sec .home-listing-button { width: 112px; min-height: 40px; border-radius: 9px; background: linear-gradient(90deg, #7c3aed, #d946ef); font-size: 14px; }
        .browse-sec .browse-meta { display: flex; align-items: center; gap: 14px; margin-top: 18px; }
        .browse-sec .browse-note { color: #aeb2e4; font-size: 14px; font-weight: 700; }
        .browse-sec .view-cat-btn { margin-left: auto; border: 0; border-radius: 10px; padding: 11px 20px; color: #fff; background: #e30613; font-size: 14.5px; font-weight: 800; }
        @media (max-width: 640px) {
            .browse-sec .home-listing-table-scroll { border-radius: 8px; }
            .browse-sec .home-listing-table { min-width: 1120px; }
            .browse-sec .view-cat-btn { width: 100%; margin-left: 0; }
            .browse-sec .browse-meta { align-items: stretch; flex-direction: column; }
        }
        @media (prefers-reduced-motion: reduce) {
            .home-listing-table tbody tr, .home-listing-button, .steps-grid > .step-card, .steps-grid > a.step-card { transition: none; }
            .hero-art-dashboard, .hero-dashboard-image, .steps-grid > .step-card, .steps-grid > a.step-card,
            .home-marketplace-table-scroll, .empty-state, .section-space details { animation: none; }
        }
    </style>
@endpush

@section('content')
    <section class="hero-section">
        <div class="container hero-grid">
            <div class="hero-copy">
                <p class="eyebrow">LinkMetrics Link Building Marketplace</p>
                <h1>The Smarter Way to Build <span>Powerful Backlinks</span></h1>
                <p class="hero-intro"><strong>LinkMetrics – Your All-in-One Link Building Marketplace</strong></p>
                <p class="hero-intro">Discover, compare, and acquire high-quality backlinks from 10,000+ websites across multiple industries. Access powerful SEO insights, evaluate website authority, explore organic traffic, and find the right publishers for your SEO campaigns.</p>
                <p class="hero-intro">From premium guest posts to seamless link insertions, LinkMetrics makes link building transparent, data-driven, and effortless.</p>
                <div class="d-flex flex-wrap gap-3 mt-4">
                    <a class="btn btn-red" href="{{ route('marketplace.index') }}">Explore Publishers</a>
                    <a class="btn btn-outline-light" href="{{ route('marketplace.index', ['service' => 'link_insertion']) }}">Find Link Opportunities</a>
                </div>
                <div class="hero-proof">
                    <span><b style="color:#ffcc29">✓</b> 10,000+ Websites</span>
                    <span><b style="color:#ffcc29">✓</b> Verified Publishers</span>
                    <span><b style="color:#ffcc29">✓</b> Real SEO Insights</span>
                    <span><b style="color:#ffcc29">✓</b> Secure Transactions</span>
                </div>
                <p class="hero-tagline"><em>Find Better Links. Build More Authority. Rank Higher.</em></p>
            </div>
            <div class="laptop" aria-hidden="true">
                <div class="laptop-screen"><div class="mock">
                    <div class="mock-top"><img src="{{ asset('images/linkmetrics-logo.svg') }}" alt=""><span class="mt-title">Premium Website Marketplace</span><span class="mt-pill">10K+ websites found</span></div>
                    <div class="mock-body"><div class="mock-side"><div class="ms-active">Buy Websites</div><div>Dashboard</div><div>My Tasks</div><div>Orders</div><div>Wallet</div><div>Invoices</div><div>Support</div></div>
                    <div class="mock-main"><h5>Premium Website Marketplace</h5><p class="mm-sub">Discover high-authority websites for guest posts and link placements.</p><div class="mock-search"><span class="ms-in">Search by domain or niche…</span><span class="ms-btn">Search</span></div>
                    <div class="mock-row"><span class="mr-dom">techdailyhub.com</span><span class="mr-pill p-teal">Technology</span><span class="mr-metric">DA <b>72</b> · DR <b>68</b><br>Traffic <b>412K</b></span><span class="mr-buy">Buy Post · $120</span></div>
                    <div class="mock-row"><span class="mr-dom">financepulse.io</span><span class="mr-pill p-orange">Finance</span><span class="mr-metric">DA <b>65</b> · DR <b>61</b><br>Traffic <b>268K</b></span><span class="mr-buy">Buy Post · $95</span></div>
                    <div class="mock-row"><span class="mr-dom">healthlineup.com</span><span class="mr-pill p-yellow">Health</span><span class="mr-metric">DA <b>58</b> · DR <b>54</b><br>Traffic <b>190K</b></span><span class="mr-buy">Buy Post · $60</span></div>
                    <div class="mock-row"><span class="mr-dom">travelnest.blog</span><span class="mr-pill p-teal">Travel</span><span class="mr-metric">DA <b>49</b> · DR <b>45</b><br>Traffic <b>96K</b></span><span class="mr-buy">Buy Post · $35</span></div></div></div></div></div><div class="laptop-base"></div>
            </div>
        </div>
        <div class="container"><div class="trust-inner">
            <strong><b class="d-block fs-3">7+</b>SEO Metrics Integrations</strong><strong><b class="d-block fs-3">50+</b>Niche Categories</strong><strong><b class="d-block fs-3">100+</b>Agencies Onboard</strong><strong><b class="d-block fs-3">10K+</b>Human-verified Website</strong>
        </div></div>
    </section>

    <div class="container search-strip" id="marketplace">
        <div class="search-card">
            <h3>Search 10,000+ verified websites</h3>
            <p>Filter by real SEO metrics — DA, PA, DR, UR, traffic, trust flow and more — before you spend a rupee.</p>
            <form class="search-form" method="GET" action="{{ route('marketplace.index') }}">
                <input type="search" name="q" placeholder="Search by domain, keyword or niche…" aria-label="Search websites">
                <select name="category" aria-label="Choose niche"><option value="">All Niches</option><option value="travel">Travel</option><option value="business">Business</option><option value="general">General</option><option value="technology">Technology</option><option value="health-wellness">Health</option><option value="finance">Finance</option><option value="casino">Casino</option><option value="crypto">Crypto</option><option value="education">Education</option><option value="real-estate">Real Estate</option><option value="automotive">Automotive</option><option value="fashion">Fashion</option><option value="food">Food</option><option value="sports">Sports</option><option value="agriculture">Agriculture</option><option value="entertainment">Entertainment</option></select>
                <button type="submit" class="btn btn-blue">Search Websites</button>
            </form>
            <div class="d-flex flex-wrap gap-2 mt-3"><span class="text-muted fw-bold me-1">Popular:</span><a class="pop-chip" href="{{ route('marketplace.index', ['category' => 'gaming']) }}">gaming</a><a class="pop-chip" href="{{ route('marketplace.index', ['category' => 'finance']) }}">Finance</a><a class="pop-chip" href="{{ route('marketplace.index', ['category' => 'technology']) }}">Technology</a><a class="pop-chip" href="{{ route('marketplace.index', ['category' => 'health-wellness']) }}">Health</a><a class="pop-chip" href="{{ route('marketplace.index') }}">Show all</a></div>
        </div>
    </div>

    <section class="section browse-sec" id="browseNiche">
        <div class="container">
            <div class="browse-head"><h2>Browse by Niche</h2><p>Pick a niche and its featured websites appear right below — DA, PA and Spam Score from Moz, DR, UR, traffic and traffic by country from Ahrefs, accepted content and live prices on every row.</p></div>
            @php
                $nicheFilters = [
                    '' => 'All', 'travel' => 'Travel', 'business' => 'Business', 'general' => 'General',
                    'technology' => 'Technology', 'health-wellness' => 'Health', 'finance' => 'Finance',
                    'casino' => 'Casino', 'crypto' => 'Crypto', 'education' => 'Education',
                    'real-estate' => 'Real Estate', 'automotive' => 'Automotive', 'fashion' => 'Fashion',
                    'food' => 'Food', 'sports' => 'Sports', 'agriculture' => 'Agriculture',
                    'entertainment' => 'Entertainment',
                ];
            @endphp
            <div class="pill-carousel">
                <button type="button" class="pill-arrow" data-pill-direction="left" aria-label="Scroll niches left">‹</button>
                <div class="pill-row" data-pill-row>
                    @foreach ($nicheFilters as $slug => $label)
                        <a class="niche-tab {{ ($selectedCategory ?? null) === $slug || (! $selectedCategory && $slug === '') ? 'on' : '' }}" href="{{ route('home', $slug ? ['category' => $slug] : []) }}#browseNiche">{{ $label }}</a>
                    @endforeach
                </div>
                <button type="button" class="pill-arrow" data-pill-direction="right" aria-label="Scroll niches right">›</button>
            </div>
            <div class="browse-table-wrap">
                @if ($featuredWebsites->isNotEmpty())
                    @include('marketplace.partials.home-listing-table', ['websites' => $featuredWebsites])
                @else
                    <div class="empty-state"><h3>New publisher sites are on the way</h3><p>Approved websites will appear here with their verified listing details.</p></div>
                @endif
                <div class="browse-meta"><span class="browse-note">Showing {{ $featuredWebsites->count() }} featured {{ $selectedCategory ? str_replace('-', ' ', $selectedCategory).' ' : '' }}websites · 10,000+ in the full marketplace</span><a class="view-cat-btn" href="{{ route('marketplace.index', $selectedCategory ? ['category' => $selectedCategory] : []) }}">View Full Marketplace →</a></div>
            </div>
        </div>
    </section>

    <section class="section" id="how-it-works">
        <div class="container">
            <div class="section-head"><span class="kicker">How It Works</span><h2>One marketplace, two ways to win</h2><p>Buyers get verified placements with protected payments. Publishers get steady orders and on-time payouts.</p></div>
            <div class="how-grid">
                <div class="how-card buyer"><h3>For Buyers</h3><ol class="how-steps"><li><span class="step-num">1</span><div><b>Find your website</b><p>Search the marketplace and compare DA, PA, DR, UR, traffic and spam score side by side.</p></div></li><li><span class="step-num">2</span><div><b>Place your order</b><p>Choose the article type — General, gaming, CBD, Crypto and more — add your content, image and notes. The price updates per type.</p></div></li><li><span class="step-num">3</span><div><b>Pay into escrow wallet</b><p>Your payment stays protected in the LinkMetrics wallet until your link is live and approved by you.</p></div></li><li><span class="step-num">4</span><div><b>Get your live link</b><p>Track every step, review the published URL, and download your GST invoice from the dashboard.</p></div></li></ol></div>
                <div class="how-card publisher"><h3>For Publishers</h3><ol class="how-steps"><li><span class="step-num">1</span><div><b>Add your website</b><p>Submit your site with DA, PA, DR, UR, traffic, top country, link type and a price for every article type you accept.</p></div></li><li><span class="step-num">2</span><div><b>Get verified</b><p>Verify ownership and pass our human review — verified sites get the badge buyers trust.</p></div></li><li><span class="step-num">3</span><div><b>Accept tasks &amp; publish</b><p>Orders arrive as tasks in your dashboard. Publish the article and submit the live link.</p></div></li><li><span class="step-num">4</span><div><b>Get paid on time</b><p>Escrow releases to your wallet the moment the buyer approves. Withdraw via bank, Razorpay or PayPal.</p></div></li></ol></div>
            </div>
            <div class="pipeline"><h3>Every order follows the same protected pipeline</h3><p class="sub">You always know exactly where your order is — no chasing publishers on email.</p><div class="pipe-steps"><div class="pipe-step"><div class="pipe-dot">1</div><b>Order Placed</b><span>Payment secured in escrow wallet</span></div><div class="pipe-step"><div class="pipe-dot">2</div><b>Order Verification</b><span>Our team checks article &amp; guidelines</span></div><div class="pipe-step"><div class="pipe-dot">3</div><b>Publisher Verification</b><span>Publisher accepts and confirms the task</span></div><div class="pipe-step"><div class="pipe-dot">4</div><b>Live Link</b><span>Article published, URL shared with you</span></div><div class="pipe-step"><div class="pipe-dot">5</div><b>Completed</b><span>You approve, escrow releases, invoice issued</span></div></div></div>
        </div>
    </section>

    <section class="section why-sec">
        <div class="container">
            <div class="section-head"><h2>Why LinkMetrics</h2><p>Built on verification, not promises — every website, publisher, metric and payment is checked before your link goes live.</p></div>
            <div class="why-grid">
                <div class="why-card"><h3>10,000+ Human-Verified Websites</h3><p>Every website is checked by a human before it is listed — no auto-approved spam sites, no PBNs, no inflated metrics.</p></div>
                <div class="why-card"><h3>Real SEO Metrics</h3><p>Semrush, DA from Moz, DR &amp; Traffic from Ahrefs, SemRush traffic, plus Trust &amp; Citation Flow — all metrics shown upfront, before you buy.</p></div>
                <div class="why-card"><h3>Verified Publishers</h3><p>Publisher identity and website ownership are verified — by meta tag, DNS or file upload — so you know exactly who is publishing your post.</p></div>
                <div class="why-card"><h3>Transparent Pricing</h3><p>A clear price per website and per content type — General, gaming, CBD, Crypto, Forex &amp; more. No hidden charges; the price changes only when you change the content type.</p></div>
                <div class="why-card"><h3>Safe Escrow Payment</h3><p>Your money stays protected in your wallet / escrow and is released to the publisher only after your live link is verified.</p></div>
                <div class="why-card"><h3>Live Link Guarantee</h3><p>If a live link is removed, you get a replacement placement or your money back to your wallet, as per policy.</p></div>
            </div>
            <div class="why-stats"><div><span class="ws-num">7+</span><span class="ws-lbl">SEO Metric Integrations</span></div><div><span class="ws-num">50+</span><span class="ws-lbl">Niche Categories</span></div><div><span class="ws-num">100+</span><span class="ws-lbl">Agencies Onboard</span></div></div>
            <div class="tools-strip"><b>Free tools included:</b><span class="tool-pill">DA Spike Checker</span><span class="tool-pill">Competitor Comparison</span><span class="tool-pill">Trust &amp; Citation Flow Analysis</span><span class="tool-pill">Bulk Domain Metrics</span></div>
        </div>
    </section>



    <section class="section services-sec">
        <div class="container">
            <div class="section-head"><span class="kicker">Our Services</span><h2>Everything your rankings need, in one place</h2></div>
            <div class="services-grid">
                <a class="service-card" href="{{ route('link-marketplace') }}"><h3>Link Marketplace</h3><p>Browse 10,000+ human-verified websites, compare DA/PA/DR/UR/Traffic, see transparent prices and buy guest posts &amp; PR placements safely through escrow.</p><b>Explore Link Marketplace →</b></a>
                <a class="service-card" href="{{ route('guest-post-service') }}"><h3>Guest Posts</h3><p>Manual placements on human-verified websites in 50+ niches, with full metrics before you buy.</p><b>Explore Guest Posts →</b></a>
                <a class="service-card" href="{{ route('pr-website') }}"><h3>PR Websites</h3><p>Get featured on real news and media outlets that build brand trust along with rankings.</p><b>Explore PR Websites →</b></a>
                <a class="service-card" href="{{ route('pr-package') }}"><h3>PR Packages</h3><p>Bundled press coverage across multiple outlets — one order, one report, complete distribution.</p><b>Explore PR Packages →</b></a>
                <a class="service-card" href="{{ route('seo-service') }}"><h3>SEO Services</h3><p>End-to-end link building campaigns planned by our in-house SEO team, reported transparently.</p><b>Explore SEO Services →</b></a>
                <a class="service-card" href="{{ route('app-development-service') }}"><h3>App Development</h3><p>iOS and Android apps designed, built and launched by the team behind 200+ shipped products.</p><b>Explore App Development →</b></a>
                <a class="service-card" href="{{ route('content-writing') }}"><h3>Content Writing</h3><p>SEO articles, guest posts and PR copy written by niche specialists — ready to publish.</p><b>Explore Content Writing →</b></a>
            </div>
        </div>
    </section>

    <section class="section testimonials-section" id="home-testimonials" aria-labelledby="testimonials-title" data-testimonials>
        <div class="container testimonials-container">
            <div class="section-head testimonial-section-head">
                <span class="kicker">Partner perspectives</span>
                <h2 id="testimonials-title">Good partnerships.<br><span>Clear perspectives.</span></h2>
                <p>Hear from buyers and publishers about their experience using LinkMetrics.</p>
            </div>
            <div class="testimonials-grid">
                <article class="testimonial-card" data-testimonial-card data-tilt style="--card-index: 0">
                    <div class="testimonial-card-head">
                        <div class="stars" role="img" aria-label="5 out of 5 stars"><span aria-hidden="true">★★★★★</span></div>
                        <span class="testimonial-number" aria-hidden="true">01</span>
                    </div>
                    <span class="testimonial-quote-mark" aria-hidden="true">“</span>
                    <blockquote>The metrics are what sold me — DA, DR, spam score and traffic by country, all on one row. We placed 40+ guest posts in the first month and every single link is still live.</blockquote>
                    <div class="testi-who">
                        <span class="testimonial-avatar" aria-hidden="true">AS</span>
                        <div class="testimonial-person"><b>Ankit Sharma</b><span>SEO Head, Digital Agency — Delhi</span></div>
                    </div>
                </article>
                <article class="testimonial-card" data-testimonial-card data-tilt style="--card-index: 1">
                    <div class="testimonial-card-head">
                        <div class="stars" role="img" aria-label="5 out of 5 stars"><span aria-hidden="true">★★★★★</span></div>
                        <span class="testimonial-number" aria-hidden="true">02</span>
                    </div>
                    <span class="testimonial-quote-mark" aria-hidden="true">“</span>
                    <blockquote>Escrow payment changed everything for us. Earlier we paid publishers directly and lost money on two sites that never published. Here, we pay only when the link is live.</blockquote>
                    <div class="testi-who">
                        <span class="testimonial-avatar" aria-hidden="true">MP</span>
                        <div class="testimonial-person"><b>Meera Pillai</b><span>Founder, SaaS Startup — Bengaluru</span></div>
                    </div>
                </article>
                <article class="testimonial-card" data-testimonial-card data-tilt style="--card-index: 2">
                    <div class="testimonial-card-head">
                        <div class="stars" role="img" aria-label="5 out of 5 stars"><span aria-hidden="true">★★★★★</span></div>
                        <span class="testimonial-number" aria-hidden="true">03</span>
                    </div>
                    <span class="testimonial-quote-mark" aria-hidden="true">“</span>
                    <blockquote>As a publisher, I get steady orders every week and payouts land on time. The per-article-type pricing means I control exactly which content my site accepts.</blockquote>
                    <div class="testi-who">
                        <span class="testimonial-avatar" aria-hidden="true">DR</span>
                        <div class="testimonial-person"><b>David Reed</b><span>Publisher, Finance Blog Network — London</span></div>
                    </div>
                </article>
            </div>
            <p class="testimonial-disclaimer">Testimonials reflect individual experiences; results may vary.</p>
        </div>
    </section>

    <section class="section" id="publisher-cta">
        <div class="container cta-band">
            <div>
                <h2>Own a website? Turn your traffic into income.</h2>
                <p>Join 10,000+ verified publishers earning from guest posts and PR placements. Set your own prices per article type, accept only the content you want, and get paid on time — every time.</p>
            </div>
            <div class="cta-points"><div><b>$0</b> listing fee — no cost to add your website</div><div><b>9</b> article types with your own price for each</div><div><b>100%</b> escrow-protected, on-time payouts</div></div>
        </div>
    </section>

    <section class="section" style="padding-top:0">
        <div class="container">
            <div class="section-head"><span class="kicker">FAQ</span><h2>Questions, answered</h2></div>
            <div class="faq-list">
                <details class="faq-item"><summary class="faq-q">How are websites verified on LinkMetrics?<span class="fx">+</span></summary><p class="faq-a">Every website passes a human review before it appears in the marketplace: we check ownership, real organic traffic, metric history (including DA spikes), spam score and link profile using Moz, Ahrefs, Majestic and Semrush data.</p></details>
                <details class="faq-item"><summary class="faq-q">How does the escrow wallet payment work?<span class="fx">+</span></summary><p class="faq-a">You add funds to your LinkMetrics wallet via Razorpay or PayPal. When you order, the amount is reserved in escrow — the publisher is paid only after your article is published and you approve the live link. If an order can't be completed, the full amount returns to your wallet.</p></details>
                <details class="faq-item"><summary class="faq-q">Why does the price change with article type?<span class="fx">+</span></summary><p class="faq-a">Publishers set their own price for each content type they accept — General, gaming, CBD, Crypto, Loan, Forex, Dating, Adult and Gambling. Sensitive niches usually cost more. Types a website doesn't accept simply can't be selected on the order page.</p></details>
                <details class="faq-item"><summary class="faq-q">What if my link is removed later?<span class="fx">+</span></summary><p class="faq-a">Every placement carries a live link guarantee. If your link is removed or the page is deleted inside the guarantee window, we arrange a replacement placement on an equal or better website, or refund the order to your wallet.</p></details>
                <details class="faq-item"><summary class="faq-q">How do I become a publisher?<span class="fx">+</span></summary><p class="faq-a">Create a free publisher account, add your website with its metrics and per-type pricing, and verify ownership. Once our team approves the listing, your site appears in the marketplace and orders start arriving as tasks in your dashboard.</p></details>
                <details class="faq-item"><summary class="faq-q">Can I order content writing along with the placement?<span class="fx">+</span></summary><p class="faq-a">Yes. On the order page you can write or paste your own article, upload a Word file, or order content from our writing team. A featured image is required for every order so your post looks complete when published.</p></details>
            </div>
        </div>
    </section>

@endsection
