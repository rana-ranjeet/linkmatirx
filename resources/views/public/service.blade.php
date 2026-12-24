@extends('layouts.site')

@section('title', $title)
@section('meta_description', $intro)

@section('content')
    <section class="service-hero">
        <div class="container service-hero-grid">
            <div>
                <p class="service-kicker">{{ $eyebrow }}</p>
                <h1>{{ $title }}</h1>
                <p class="service-intro">{{ $intro }}</p>
                <div class="service-hero-actions">
                    @if (Route::has($primaryRoute))
                        <a class="btn btn-red" href="{{ route($primaryRoute) }}">{{ $primaryLabel }}</a>
                    @endif
                    @if (Route::has($secondaryRoute))
                        <a class="btn btn-outline-light" href="{{ route($secondaryRoute) }}">{{ $secondaryLabel }}</a>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <section class="service-section">
        <div class="container">
            <div class="service-section-head"><h2>{{ $featuresTitle }}</h2></div>
            <div class="service-feature-grid">
                @foreach ($features as $feature)
                    <article class="service-feature-card"><h3>{{ $feature['title'] }}</h3><p>{{ $feature['body'] }}</p></article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="service-section service-section-tint">
        <div class="container">
            <div class="service-section-head"><h2>{{ $stepsTitle }}</h2></div>
            <div class="service-steps-grid">
                @foreach ($steps as $step)
                    <article class="service-step-card"><span>{{ $loop->iteration }}</span><h3>{{ $step['title'] }}</h3><p>{{ $step['body'] }}</p></article>
                @endforeach
            </div>
        </div>
    </section>

    <section class="service-section">
        <div class="container service-includes-wrap">
            <div class="service-section-head"><h2>{{ $includesTitle }}</h2></div>
            <ul class="service-includes">
                @foreach ($includes as $item)
                    <li>{{ $item }}</li>
                @endforeach
            </ul>
        </div>
    </section>

    @isset($contentSections)
        @foreach ($contentSections as $section)
            <section class="service-section service-section-tint">
                <div class="container service-includes-wrap">
                    <div class="service-section-head"><h2>{{ $section['title'] }}</h2></div>
                    @foreach ($section['paragraphs'] ?? [] as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                    @if (!empty($section['items']))
                        <ul class="service-includes">
                            @foreach ($section['items'] as $item)
                                <li>{{ $item }}</li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </section>
        @endforeach
    @endisset

    <section class="service-section service-section-tint">
        <div class="container">
            <div class="service-section-head"><p class="kicker">FAQ</p><h2>Frequently asked questions</h2></div>
            <div class="faq-list">
                @foreach ($faqs as $faq)
                    <details class="faq-item"><summary class="faq-q">{{ $faq['question'] }}<span class="fx">+</span></summary><p class="faq-a">{{ $faq['answer'] }}</p></details>
                @endforeach
            </div>
        </div>
    </section>

    <section class="section" id="service-cta">
        <div class="container cta-band">
            <div><h2>{{ $ctaTitle }}</h2><p>{{ $ctaText }}</p></div>
            <div class="cta-points"><div><b>Browse</b> current listings</div><div><b>Compare</b> service details</div><div><b>Review</b> order terms</div></div>
        </div>
    </section>
@endsection
