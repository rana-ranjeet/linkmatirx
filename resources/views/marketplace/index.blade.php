@extends('layouts.site')

@section('title', 'Publisher marketplace')

@section('content')
    <section class="page-hero">
        <div class="container">
            <p class="eyebrow">Publisher directory</p>
            <h1>Find your next publishing partner</h1>
            <p>Compare approved publisher websites. Unavailable third-party metrics are clearly marked.</p>
        </div>
    </section>
    <section class="section-space">
        <div class="container">
            <section class="marketplace-filter-section" id="pricing">
                <h2>Filter websites</h2>
                @include('marketplace.partials.filters', [
                    'filterAction' => route('marketplace.index'),
                    'clearFiltersUrl' => route('marketplace.index'),
                ])
            </section>
            <div class="marketplace-results">
                <div class="results-heading">
                    <p>Showing {{ $websites->count() }} of {{ $matchedWebsiteCount }} matching {{ Str::plural('website', $matchedWebsiteCount) }}</p>
                </div>
                @if ($websites->isNotEmpty())
                    <div class="website-grid">
                        @foreach ($websites as $website)
                            @include('marketplace.partials.website-card', ['website' => $website])
                        @endforeach
                    </div>
                    @include('marketplace.partials.guest-gate')
                    @if (method_exists($websites, 'links'))
                        <div class="pagination-wrap">{{ $websites->links() }}</div>
                    @endif
                @else
                    <div class="empty-state">
                        <span class="empty-icon">⌕</span>
                        <h2>No websites match these filters</h2>
                        <p>Try widening your criteria or clear the filters to see all approved listings.</p>
                        <a class="btn btn-outline-primary" href="{{ route('marketplace.index') }}">Clear filters</a>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection
