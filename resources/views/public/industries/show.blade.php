@extends('layouts.site')

@section('title', $industry['title'])
@section('meta_description', $industry['intro'])

@section('content')
    <section class="service-hero">
        <div class="container service-hero-grid">
            <div>
                <p class="service-kicker">{{ $industry['label'] }} link building</p>
                <h1>{{ $industry['title'] }}</h1>
                <p class="service-intro">{{ $industry['intro'] }}</p>
                <div class="service-hero-actions">
                    <a class="btn btn-red" href="{{ route('marketplace.index', ['category' => $slug]) }}">Browse {{ $industry['label'] }} websites</a>
                </div>
            </div>
        </div>
    </section>

    <section class="service-section service-section-tint" id="industry-websites">
        <div class="container">
            <div class="service-section-head">
                <h2>Browse {{ $industry['label'] }} websites</h2>
                <p>Filter publishers by price, SEO metrics, traffic, country, language, link type, and accepted content.</p>
            </div>
            <div class="industry-filter-wrap">
                @include('marketplace.partials.filters', [
                    'filterAction' => route('industries.'.$slug),
                    'clearFiltersUrl' => route('industries.'.$slug).'#industry-websites',
                    'lockedCategory' => true,
                    'lockedCategoryLabel' => $industry['label'],
                ])
            </div>
            <p class="marketplace-result-count">Showing {{ $websites->count() }} of {{ $matchedWebsiteCount }} matching {{ Str::plural('website', $matchedWebsiteCount) }}</p>
            <div class="website-grid">
                @forelse ($websites as $website)
                    @include('marketplace.partials.website-card', ['website' => $website])
                @empty
                    <div class="empty-state"><h3>No websites match these filters</h3><p>Try clearing one or more filters to see available {{ strtolower($industry['label']) }} websites.</p></div>
                @endforelse
            </div>
            @include('marketplace.partials.guest-gate')
            @if (method_exists($websites, 'links'))
                <div class="pagination-wrap">{{ $websites->links() }}</div>
            @endif
        </div>
    </section>

    @if ($landing)
        <section class="service-section">
            <div class="container">
                <div class="service-section-head">
                    <h2>{{ $industry['listTitle'] }}</h2>
                    <p>{{ $landing['list_intro'] }}</p>
                </div>
            </div>
        </section>

        <section class="service-section service-section-tint">
            <div class="container">
                <div class="service-section-head">
                    <h2>{{ $landing['definition_title'] }}</h2>
                    <p>{{ $landing['definition'] }}</p>
                </div>
                <div class="service-section-head">
                    <h2>{{ $landing['importance_title'] }}</h2>
                    <p>{{ $landing['importance'] }}</p>
                </div>
            </div>
        </section>

        <section class="service-section">
            <div class="container">
                <div class="service-section-head"><h2>{{ $landing['topics_title'] }}</h2></div>
                <div class="service-feature-grid">
                    @foreach ($industry['topics'] as $topic)
                        <article class="service-feature-card"><h3>{{ $topic['title'] }}</h3><p>{{ $topic['body'] }}</p></article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="service-section service-section-tint">
            <div class="container">
                <div class="service-section-head"><h2>{{ $landing['benefits_title'] }}</h2></div>
                <div class="service-feature-grid">
                    @foreach ($landing['benefits'] as $benefit)
                        <article class="service-feature-card"><h3>{{ $benefit['title'] }}</h3><p>{{ $benefit['body'] }}</p></article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="service-section">
            <div class="container">
                <div class="service-section-head">
                    <h2>{{ $landing['buy_title'] }}</h2>
                    <p>{{ $landing['buy_intro'] }}</p>
                </div>
                <div class="service-steps-grid">
                    @foreach ($landing['steps'] as $step)
                        <article class="service-step-card"><span>{{ $loop->iteration }}</span><h3>{{ $step['title'] }}</h3><p>{{ $step['body'] }}</p></article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="service-section service-section-tint">
            <div class="container service-includes-wrap">
                <div class="service-section-head"><h2>{{ $landing['best_practices_title'] }}</h2></div>
                <p>{{ $landing['best_practices'] }}</p>
            </div>
        </section>
    @else
        <section class="service-section">
            <div class="container">
                <div class="service-section-head">
                    <h2>{{ $industry['listTitle'] }}</h2>
                    <p>Explore publishers relevant to {{ strtolower($industry['label']) }} and review each listing’s details, audience, and requirements before you choose.</p>
                </div>
                <div class="service-feature-grid">
                    @foreach ($industry['topics'] as $topic)
                        <article class="service-feature-card">
                            <h3>{{ $topic['title'] }}</h3>
                            <p>{{ $topic['body'] }}</p>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="service-section service-section-tint">
            <div class="container">
                <div class="service-section-head">
                    <h2>What Is a {{ $industry['label'] }} Guest Post?</h2>
                    <p>{{ $industry['definition'] }}</p>
                </div>
                <div class="service-section-head">
                    <h2>Why {{ $industry['label'] }} Link Building Matters</h2>
                    <p>{{ $industry['importance'] }}</p>
                </div>
            </div>
        </section>

        <section class="service-section">
            <div class="container">
                <div class="service-section-head"><h2>How to Find and Order a Relevant Placement</h2></div>
                <div class="service-steps-grid">
                    <article class="service-step-card"><span>1</span><h3>Browse publishers</h3><p>Open the {{ $industry['label'] }} marketplace listings and compare available websites.</p></article>
                    <article class="service-step-card"><span>2</span><h3>Check the listing</h3><p>Review the publisher’s description, services, price, and content requirements.</p></article>
                    <article class="service-step-card"><span>3</span><h3>Prepare your content</h3><p>Choose a topic that fits the publication and its readers. Confirm content options during checkout.</p></article>
                    <article class="service-step-card"><span>4</span><h3>Track your order</h3><p>Use your account to follow order updates and review the published URL when it is provided.</p></article>
                </div>
            </div>
        </section>

        <section class="service-section service-section-tint">
            <div class="container service-includes-wrap">
                <div class="service-section-head"><h2>Best Practices for {{ $industry['label'] }} Link Building</h2></div>
                <ul class="service-includes">
                    <li>Choose websites whose subject and audience fit your campaign.</li>
                    <li>Write original, helpful content that follows the publisher’s guidelines.</li>
                    <li>Use descriptive, natural anchor text and link to a genuinely useful page.</li>
                    <li>Review listing details and delivery expectations before ordering.</li>
                    <li>Build a balanced marketing strategy; do not rely on backlinks alone.</li>
                    <li>Measure outcomes over time without assuming any ranking is guaranteed.</li>
                </ul>
            </div>
        </section>
    @endif

    <section class="service-section">
        <div class="container">
            <div class="service-section-head"><p class="kicker">FAQ</p><h2>Frequently Asked Questions</h2></div>
            <div class="faq-list">
                @foreach ($industry['faqs'] as $faq)
                    <details class="faq-item">
                        <summary class="faq-q">{{ $faq['question'] }}<span class="fx">+</span></summary>
                        <p class="faq-a">{{ $faq['answer'] }}</p>
                    </details>
                @endforeach
            </div>
        </div>
    </section>
@endsection
