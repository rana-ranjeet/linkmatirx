@extends('layouts.site')

@section('title', $title)

@section('content')
    <section class="page-hero">
        <div class="container">
            <p class="eyebrow">{{ $eyebrow }}</p>
            <h1>{{ $title }}</h1>
            <p>{{ $intro }}</p>
        </div>
    </section>
    <section class="section-space">
        <div class="container">
            @if ($slug === 'privacy')
                @include('public.privacy-policy')
            @elseif ($slug === 'disclaimer')
                @include('public.disclaimer')
            @elseif (!empty($sections))
                <div class="about-content-sections">
                    @foreach ($sections as $section)
                        <section class="about-content-section">
                            <h2>{{ $section['title'] }}</h2>
                            @foreach ($section['paragraphs'] ?? [] as $paragraph)
                                <p class="about-content-copy">{{ $paragraph }}</p>
                            @endforeach
                            @if (!empty($section['cards']))
                                <div class="service-feature-grid">
                                    @foreach ($section['cards'] as $card)
                                        <article class="service-feature-card">
                                            <h3>{{ $card['title'] }}</h3>
                                            <p>{{ $card['body'] }}</p>
                                        </article>
                                    @endforeach
                                </div>
                            @endif
                            @if (!empty($section['links']))
                                <ul class="service-includes about-content-links">
                                    @foreach ($section['links'] as $link)
                                        <li><a href="{{ route($link['route']) }}">{{ $link['label'] }}</a></li>
                                    @endforeach
                                </ul>
                            @endif
                        </section>
                    @endforeach
                </div>
            @elseif ($cards)
                <div class="steps-grid info-card-grid">
                    @foreach ($cards as $card)
                        <article class="step-card"><span class="step-number">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span><h2>{{ $card['title'] }}</h2><p>{{ $card['body'] }}</p></article>
                    @endforeach
                </div>
            @else
                <div class="empty-state">
                    <span class="empty-icon">✦</span>
                    <h2>We are getting this ready</h2>
                    <p>This page will be updated as LINKMETRICS’s marketplace launches. For policies, obtain a review appropriate to your operating region before production use.</p>
                </div>
            @endif
            <div class="info-page-cta"><a class="btn btn-primary" href="{{ route($route) }}">{{ $cta }} <span aria-hidden="true">&rarr;</span></a></div>
        </div>
    </section>
@endsection
