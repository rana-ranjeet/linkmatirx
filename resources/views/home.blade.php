@extends('layouts.site')

@section('title', 'Build Quality Backlinks That Drive Real SEO Growth')
@section('meta_description', 'Find niche-relevant guest posting and link-building opportunities with quality websites, transparent pricing, and reliable publishing services.')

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
        .hero-art-dashboard { overflow: visible; }
        .hero-dashboard-image { display: block; width: 100%; max-width: 650px; height: auto; object-fit: contain; animation: home-dashboard-float 6s ease-in-out infinite; }
        .home-testimonial-rating { margin-bottom: .65rem; color: #e6a700; font-size: 1.15rem; letter-spacing: .12em; line-height: 1.2; }
        .home-testimonial-rating small { margin-left: .35rem; color: #667085; font-size: .78rem; letter-spacing: 0; }
        @keyframes home-dashboard-float {
            0%, 100% { transform: translateY(0); }
            50% { transform: translateY(-9px); }
        }
        @media (min-width: 1200px) {
            .home-marketplace-table-container { width: calc(100vw - 48px); max-width: 1680px; }
        }
        @media (prefers-reduced-motion: reduce) {
            .home-listing-table tbody tr, .home-listing-button { transition: none; }
            .hero-dashboard-image { animation: none; }
        }
    </style>
@endpush

@section('content')
    <section class="hero-section">
        <div class="container hero-grid">
            <div class="hero-copy">
                <p class="eyebrow">The publisher marketplace built for clarity</p>
                <h1>Build Quality Backlinks<br><span>That Drive Real SEO Growth</span></h1>
                <p class="hero-intro">Discover niche-relevant guest posting and link-building opportunities to improve your website's authority and online visibility. Explore quality websites, transparent pricing, and reliable publishing services designed to support your SEO growth.</p>
                <form class="hero-search" method="GET" action="{{ route('marketplace.index') }}">
                    <label class="visually-hidden" for="hero-search">Search by website or topic</label>
                    <input id="hero-search" name="q" type="search" placeholder="Search websites or topics">
                    <button class="btn btn-primary" type="submit">Explore Websites <span aria-hidden="true">&rarr;</span></button>
                </form>
                <a class="text-link mt-3" href="#how-it-works">How It Works <span aria-hidden="true">&darr;</span></a>
                <div class="hero-proof">
                    <span><strong>{{ number_format($approvedWebsiteCount) }}</strong> approved websites</span>
                    <span><strong>{{ number_format($publisherCount) }}</strong> publishers</span>
                </div>
            </div>
            <div class="hero-art hero-art-dashboard">
                <img class="hero-dashboard-image" src="{{ asset('images/linkvio-dashboard-preview.png') }}" alt="LinkVio publisher dashboard displayed on a laptop">
            </div>
        </div>
    </section>

    <section class="trust-strip">
        <div class="container trust-inner">
            <span>Built for teams who value</span>
            <strong>Transparency</strong><strong>Quality</strong><strong>Better partnerships</strong>
        </div>
    </section>

    <section class="section-space" id="marketplace">
        <div class="container home-marketplace-table-container">
            <div class="section-heading">
                <div>
                    <p class="eyebrow">A marketplace with context</p>
                    <h2>Featured Websites</h2>
                </div>
                <a class="text-link" href="{{ route('marketplace.index') }}">Browse all websites <span aria-hidden="true">&rarr;</span></a>
            </div>
            <div class="section-intro-copy">
                <p class="text-muted mb-1">Find selected publishing opportunities for your next link-building campaign.</p>
                <p class="text-muted mb-4">Discover guest blogging opportunities in various industries by reviewing some of the best guest blogging sites on the web. Evaluate the information for each site, such as niche alignment, domain authority (DA) metrics, projected visitor volume, and publishing choices, to determine which ones will assist you in meeting your SEO goals.</p>
            </div>
            @if ($featuredWebsites->isNotEmpty())
                @include('marketplace.partials.home-listing-table', ['websites' => $featuredWebsites])
            @else
                <div class="empty-state">
                    <span class="empty-icon">↗</span>
                    <h3>New publisher sites are on the way</h3>
                    <p>Approved websites will appear here with their verified listing details. No metrics are shown until a provider supplies them.</p>
                    <a class="btn btn-outline-primary" href="{{ route('register', ['role' => 'publisher']) }}">Become a publisher</a>
                </div>
            @endif
        </div>
    </section>

    <section class="section-space section-tint" id="how-it-works">
        <div class="container">
            <div class="section-heading section-heading-center">
                <div><p class="eyebrow">Straightforward by design</p><h2>How LinkMetrics Works - Simple, Fast &amp; Easy</h2></div>
            </div>
            <div class="steps-grid">
                <article class="step-card"><span class="step-number">01</span><h3>Choose Your Requirements</h3><p>Select your preferred niche, website metrics, target URLs, and link-building requirements.</p></article>
                <article class="step-card"><span class="step-number">02</span><h3>Explore Relevant Websites</h3><p>Browse our website inventory and find relevant publishing opportunities that match your SEO strategy.</p></article>
                <article class="step-card"><span class="step-number">03</span><h3>Place Your Order</h3><p>Share your content or let our team create SEO-friendly articles tailored to your target website.</p></article>
                <article class="step-card"><span class="step-number">04</span><h3>Get Your Backlinks</h3><p>We coordinate the publishing process and share your live backlink URLs once your placements are completed.</p></article>
            </div>
        </div>
    </section>

    <section class="section-space">
        <div class="container">
            <div class="section-heading section-heading-center">
                <div><p class="eyebrow">Why LinkMetrics</p><h2>What Makes Us Different?</h2></div>
            </div>
            <div class="steps-grid">
                <article class="step-card"><h3>Niche-Relevant Websites</h3><p>We look at websites that fit your business, target market, and keyword research when building a link profile for you to ensure that the links are more applicable to your business.</p></article>
                <article class="step-card"><h3>Quality-Focused Approach</h3><p>All opportunities are evaluated based on their relevance to the website, the quality of content on each opportunity, and what can be learned from evaluating existing SEO data.</p></article>
                <article class="step-card"><h3>Transparent Pricing</h3><p>Know exactly how much your services will cost you with clear pricing information and simple, direct descriptions of the service. You won't be surprised by extra costs or other issues.</p></article>
                <article class="step-card"><h3>Experienced SEO Team</h3><p>We have an understanding of SEO, content optimization, and link building strategies so that we can assist in making knowledgeable decisions.</p></article>
                <article class="step-card"><h3>On-Time Delivery</h3><p>At all times, we respect your schedule and strive to fulfill your publishing requirements on time.</p></article>
                <article class="step-card"><h3>Dedicated Support</h3><p>Whenever you require assistance in choosing websites, ordering, or monitoring your advertising campaign.</p></article>
            </div>
        </div>
    </section>

    <section class="section-space section-tint">
        <div class="container">
            <div class="section-heading section-heading-center">
                <div>
                    <p class="eyebrow">Find your industry</p>
                    <h2>Browse by Niche</h2>
                    <p>Find highly specific guest posting opportunities in your exact niche.</p>
                    <p class="mt-2">Not every backlink has the same value. Because of this, we categorize the publishing options available to you according to the industry and/or niche you work in. LinkMetrics allows you to find sites that have connections with your company. If you are in the technology sector, the financial sector, the health sector, the travel sector, etc., look for guest posting opportunities within those sectors that meet your link-building objectives.</p>
                </div>
            </div>
            <div class="steps-grid">
                <a class="step-card" href="{{ route('marketplace.index', ['category' => 'technology']) }}"><h3>Technology</h3><p>Tech blogs, software, SaaS, and IT websites.</p></a>
                <a class="step-card" href="{{ route('marketplace.index', ['category' => 'finance']) }}"><h3>Business &amp; Finance</h3><p>Business, banking, finance, and investment blogs.</p></a>
                <a class="step-card" href="{{ route('marketplace.index', ['category' => 'health-wellness']) }}"><h3>Health &amp; Fitness</h3><p>Healthcare, wellness, fitness, and lifestyle websites.</p></a>
                <a class="step-card" href="{{ route('marketplace.index', ['category' => 'travel']) }}"><h3>Travel</h3><p>Travel guides, tourism, hotels, and destination blogs.</p></a>
                <a class="step-card" href="{{ route('marketplace.index', ['q' => 'marketing']) }}"><h3>Digital Marketing</h3><p>SEO, marketing, advertising, and agency websites.</p></a>
                <a class="step-card" href="{{ route('marketplace.index', ['category' => 'education']) }}"><h3>Education</h3><p>Education, learning, career, and academic blogs.</p></a>
            </div>
            <div class="info-page-cta"><a class="btn btn-outline-primary" href="{{ route('marketplace.index') }}">Explore All Websites</a></div>
        </div>
    </section>

    <section class="section-space">
        <div class="container">
            <div class="section-heading section-heading-center">
                <div>
                    <p class="eyebrow">Customer feedback</p>
                    <h2>Sample Customer Feedback</h2>
                    <p>We build long-term relationships with my clients by providing them with high-quality service, and I always communicate openly and honestly.</p>
                    <p class="mt-2">We focus on making link building easy for our customers. We do this by providing relevant website opportunities, clear communication, and dependable publishing support.</p>
                </div>
            </div>
            <div class="steps-grid">
                <article class="step-card">
                    <div class="home-testimonial-rating" aria-label="Sample rating: 5 out of 5 stars"><span aria-hidden="true">★★★★★</span><small>5.0 / 5 · Sample</small></div>
                    <p>"The team made our guest posting process simple. Website selection was straightforward, and communication throughout the campaign was excellent."</p>
                    <strong>Aarav Sharma <span class="text-muted fw-normal">· Sample buyer</span></strong>
                    <small class="d-block mt-2 text-muted">Illustrative sample testimonial — fictional name, not a verified customer review.</small>
                </article>
                <article class="step-card">
                    <div class="home-testimonial-rating" aria-label="Sample rating: 5 out of 5 stars"><span aria-hidden="true">★★★★★</span><small>5.0 / 5 · Sample</small></div>
                    <p>"We found relevant websites for our niche and received regular updates throughout the publishing process. A smooth experience overall."</p>
                    <strong>Priya Mehta <span class="text-muted fw-normal">· Sample buyer</span></strong>
                    <small class="d-block mt-2 text-muted">Illustrative sample testimonial — fictional name, not a verified customer review.</small>
                </article>
                <article class="step-card">
                    <div class="home-testimonial-rating" aria-label="Sample rating: 5 out of 5 stars"><span aria-hidden="true">★★★★★</span><small>5.0 / 5 · Sample</small></div>
                    <p>"Great support, transparent pricing, and an easy ordering process. Looking forward to working with the team again."</p>
                    <strong>Daniel Brooks <span class="text-muted fw-normal">· Sample buyer</span></strong>
                    <small class="d-block mt-2 text-muted">Illustrative sample testimonial — fictional name, not a verified customer review.</small>
                </article>
            </div>
        </div>
    </section>

    <section class="cta-section">
        <div class="container cta-inner">
            <div>
                <p class="eyebrow">Your next partnership starts here</p>
                <h2>Ready to Build Better Backlinks?</h2>
                <p class="mb-0">Discover relevant websites, explore guest posting opportunities, and take the next step toward strengthening your website's SEO strategy.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-light" href="{{ route('marketplace.index') }}">Explore Websites <span aria-hidden="true">&rarr;</span></a>
                <a class="btn btn-outline-light" href="#how-it-works">How It Works</a>
            </div>
        </div>
    </section>

    <section class="section-space section-tint">
        <div class="container">
            <div class="section-heading section-heading-center">
                <div><p class="eyebrow">Helpful answers</p><h2>Frequently Asked Questions</h2></div>
            </div>
            <div class="mx-auto" style="max-width: 860px;">
                <details class="border rounded-3 p-3 mb-3 bg-white">
                    <summary class="fw-semibold">1. What are link-building services?</summary>
                    <p class="mt-2 mb-0">Link-building services help businesses acquire backlinks from other relevant websites. These links can support SEO efforts, improve website discoverability, and help build a stronger online presence.</p>
                </details>
                <details class="border rounded-3 p-3 mb-3 bg-white">
                    <summary class="fw-semibold">2. What is guest posting in SEO?</summary>
                    <p class="mt-2 mb-0">Guest posting is the process of publishing original articles on third-party websites with relevant backlinks pointing to your website. It helps businesses reach new audiences and build industry-relevant links.</p>
                </details>
                <details class="border rounded-3 p-3 mb-3 bg-white">
                    <summary class="fw-semibold">3. How can I find websites for guest posting?</summary>
                    <p class="mt-2 mb-0">You can browse our website inventory by niche, SEO metrics, organic traffic, and publishing prices. Choose websites that match your industry and link-building requirements.</p>
                </details>
                <details class="border rounded-3 p-3 mb-3 bg-white">
                    <summary class="fw-semibold">4. Do you provide dofollow backlinks?</summary>
                    <p class="mt-2 mb-0">Backlink attributes depend on the publishing website's policies and editorial guidelines. You can check the available link type before placing an order.</p>
                </details>
                <details class="border rounded-3 p-3 mb-3 bg-white">
                    <summary class="fw-semibold">5. Can I choose my preferred websites?</summary>
                    <p class="mt-2 mb-0">Yes. You can explore available publishing opportunities and select websites based on your preferred niche, website metrics, budget, and SEO requirements.</p>
                </details>
                <details class="border rounded-3 p-3 mb-3 bg-white">
                    <summary class="fw-semibold">6. Do you offer bulk link-building services?</summary>
                    <p class="mt-2 mb-0">Yes. We support bulk link-building requirements for SEO agencies, digital marketing companies, freelancers, and businesses managing multiple websites.</p>
                </details>
                <details class="border rounded-3 p-3 mb-3 bg-white">
                    <summary class="fw-semibold">7. Can I provide my own guest post content?</summary>
                    <p class="mt-2 mb-0">Yes. You can submit your own original content for publishing. The article must follow the selected website's editorial guidelines and approval requirements.</p>
                </details>
                <details class="border rounded-3 p-3 mb-3 bg-white">
                    <summary class="fw-semibold">8. How long does it take to publish a guest post?</summary>
                    <p class="mt-2 mb-0">Publishing time depends on the selected website, content approval, and publisher availability. We provide estimated delivery timelines when you place an order.</p>
                </details>
                <details class="border rounded-3 p-3 mb-3 bg-white">
                    <summary class="fw-semibold">9. What SEO metrics should I consider before buying backlinks?</summary>
                    <p class="mt-2 mb-0">Consider website relevance, organic traffic, backlink profile, content quality, and domain metrics such as DA and DR. Avoid choosing websites based only on third-party authority scores.</p>
                </details>
                <details class="border rounded-3 p-3 mb-3 bg-white">
                    <summary class="fw-semibold">10. Do you provide white-label link-building services?</summary>
                    <p class="mt-2 mb-0">Yes, you can offer white-label link-building solutions for SEO agencies and digital marketing professionals who want to manage backlink campaigns for their clients under their own brand.</p>
                </details>
            </div>
        </div>
    </section>

    <section class="section-space">
        <div class="container value-grid">
            <article class="value-panel value-advertiser">
                <p class="eyebrow">For advertisers</p>
                <h2>Make confident choices for your next campaign.</h2>
                <p>Browse publisher listings with clear pricing and the details you need to evaluate fit.</p>
                <a class="btn btn-primary" href="{{ route('marketplace.index') }}">Explore websites</a>
            </article>
            <article class="value-panel value-publisher">
                <p class="eyebrow">For publishers</p>
                <h2>Bring your publication to the right partners.</h2>
                <p>Build a listing, set your service pricing, and submit it for review through your publisher dashboard.</p>
                <a class="btn btn-outline-primary" href="{{ route('register', ['role' => 'publisher']) }}">List your website</a>
            </article>
        </div>
    </section>
@endsection
