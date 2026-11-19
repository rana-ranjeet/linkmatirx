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
        <div class="container marketplace-layout">
            <aside class="filter-panel" id="pricing">
                <h2>Filter websites</h2>
                <form method="GET" action="{{ route('marketplace.index') }}" class="form-stack">
                    <div>
                        <label class="form-label" for="filter-category">Niche</label>
                        <select class="form-select" id="filter-category" name="category">
                            <option value="">All niches</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <fieldset class="marketplace-price-filter">
                        <legend class="form-label">Maximum price</legend>
                        <div class="marketplace-price-inputs">
                            <input class="form-control" id="filter-price" name="max_price" type="number" min="0" step="1" value="{{ $filters['max_price'] ?? '' }}" placeholder="Any price" aria-label="Maximum price in selected currency" data-price-input>
                            <select class="form-select" id="filter-currency" name="currency" aria-label="Price currency" data-price-currency>
                                <option value="">Currency</option>
                                @foreach ($currencies as $currency)
                                    <option value="{{ $currency }}" @selected(($filters['currency'] ?? '') === $currency)>{{ $currency }}</option>
                                @endforeach
                            </select>
                        </div>
                        <small class="marketplace-price-help">Choose a currency when setting a maximum.</small>
                    </fieldset>
                    @if (in_array($filters['service'] ?? null, ['guest_post', 'link_insertion'], true))
                        <input type="hidden" name="service" value="{{ $filters['service'] }}">
                    @endif
                    <button class="btn btn-primary w-100" type="submit">Apply filters</button>
                    <a class="btn btn-outline-secondary w-100" href="{{ route('marketplace.index') }}">Clear filters</a>
                </form>
            </aside>
            <div class="marketplace-results">
                <div class="results-heading"><p>{{ $websites->total() }} approved {{ Str::plural('website', $websites->total()) }}</p></div>
                @if ($websites->isNotEmpty())
                    <div class="website-grid">
                        @foreach ($websites as $website)
                            @include('marketplace.partials.website-card', ['website' => $website])
                        @endforeach
                    </div>
                    <div class="pagination-wrap">{{ $websites->links() }}</div>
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
    <script>
        (() => {
            const price = document.querySelector('[data-price-input]');
            const currency = document.querySelector('[data-price-currency]');
            const updateCurrencyRequirement = () => {
                currency.required = price.value !== '';
            };
            price.addEventListener('input', updateCurrencyRequirement);
            updateCurrencyRequirement();
        })();
    </script>
@endsection
