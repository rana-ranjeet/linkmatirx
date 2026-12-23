<form method="GET" action="{{ $filterAction }}" class="marketplace-filter-card">
    @if (! empty($lockedCategory))
            <div class="marketplace-filter-field marketplace-filter-field-category marketplace-locked-category">
            <span class="form-label marketplace-filter-label">
                @include('marketplace.partials.filter-icon', ['name' => 'category'])
                Category
            </span>
            <span class="marketplace-category-lock">{{ $lockedCategoryLabel }} <span aria-hidden="true">🔒</span></span>
            <input type="hidden" name="category" value="{{ $filters['category'] ?? '' }}">
        </div>
    @else
        <div class="marketplace-filter-field marketplace-filter-field-category">
            <label class="form-label marketplace-filter-label" for="filter-category">
                @include('marketplace.partials.filter-icon', ['name' => 'category'])
                Niche / Category
            </label>
            <select class="form-select" id="filter-category" name="category">
                <option value="">All niches</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->slug }}" @selected(($filters['category'] ?? '') === $category->slug)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>
    @endif
    @if (in_array($filters['service'] ?? null, ['guest_post', 'link_insertion'], true))
        <input type="hidden" name="service" value="{{ $filters['service'] }}">
    @endif

    <div class="marketplace-filter-field marketplace-filter-field-search">
        <label class="form-label marketplace-filter-label" for="filter-search">
            @include('marketplace.partials.filter-icon', ['name' => 'search'])
            Search website
        </label>
        <input class="form-control" id="filter-search" type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Website URL or domain">
    </div>

    <fieldset class="marketplace-filter-group marketplace-filter-field marketplace-filter-field-price">
        <legend class="form-label marketplace-filter-label">
            @include('marketplace.partials.filter-icon', ['name' => 'price'])
            Price range
        </legend>
        <div class="marketplace-filter-pair">
            <input class="form-control" type="number" min="0" step="1" name="min_price" value="{{ $filters['min_price'] ?? '' }}" placeholder="Min" aria-label="Minimum price">
            <input class="form-control" type="number" min="0" step="1" name="max_price" value="{{ $filters['max_price'] ?? '' }}" placeholder="Max" aria-label="Maximum price">
        </div>
    </fieldset>

    <div class="marketplace-filter-field marketplace-filter-field-currency">
        <label class="form-label marketplace-filter-label" for="filter-currency">
            @include('marketplace.partials.filter-icon', ['name' => 'currency'])
            Currency
        </label>
        <select class="form-select" id="filter-currency" name="currency" data-filter-currency>
            <option value="">Any currency</option>
            @foreach ($currencies as $currency)
                <option value="{{ $currency }}" @selected(($filters['currency'] ?? '') === $currency)>{{ $currency }}</option>
            @endforeach
        </select>
    </div>

    <div class="marketplace-filter-field marketplace-filter-field-traffic">
        <label class="form-label marketplace-filter-label" for="filter-traffic">
            @include('marketplace.partials.filter-icon', ['name' => 'traffic'])
            Minimum Traffic
        </label>
        <input class="form-control" id="filter-traffic" type="number" min="0" name="min_traffic" value="{{ $filters['min_traffic'] ?? '' }}" placeholder="Any">
    </div>

    <div class="marketplace-filter-field marketplace-filter-field-country">
        <label class="form-label marketplace-filter-label" for="filter-country">
            @include('marketplace.partials.filter-icon', ['name' => 'country'])
            Country
        </label>
        <input class="form-control" id="filter-country" type="text" name="country" maxlength="2" value="{{ $filters['country'] ?? '' }}" placeholder="US">
    </div>

    <div class="marketplace-filter-field marketplace-filter-field-dr">
        <label class="form-label marketplace-filter-label" for="filter-dr">
            @include('marketplace.partials.filter-icon', ['name' => 'dr'])
            Minimum DR
        </label>
        <input class="form-control" id="filter-dr" type="number" min="0" max="100" name="min_dr" value="{{ $filters['min_dr'] ?? '' }}" placeholder="Any">
    </div>

    <div class="marketplace-filter-field marketplace-filter-field-da">
        <label class="form-label marketplace-filter-label" for="filter-da">
            @include('marketplace.partials.filter-icon', ['name' => 'da'])
            Minimum DA
        </label>
        <input class="form-control" id="filter-da" type="number" min="0" max="100" name="min_da" value="{{ $filters['min_da'] ?? '' }}" placeholder="Any">
    </div>

    <div class="marketplace-filter-field marketplace-filter-field-pa">
        <label class="form-label marketplace-filter-label" for="filter-pa">
            @include('marketplace.partials.filter-icon', ['name' => 'pa'])
            Minimum PA
        </label>
        <input class="form-control" id="filter-pa" type="number" min="0" max="100" name="min_pa" value="{{ $filters['min_pa'] ?? '' }}" placeholder="Any">
    </div>

    <div class="marketplace-filter-field marketplace-filter-field-ur">
        <label class="form-label marketplace-filter-label" for="filter-ur">
            @include('marketplace.partials.filter-icon', ['name' => 'ur'])
            Minimum UR
        </label>
        <input class="form-control" id="filter-ur" type="number" min="0" max="100" name="min_ur" value="{{ $filters['min_ur'] ?? '' }}" placeholder="Any">
    </div>

    <div class="marketplace-filter-field marketplace-filter-field-language">
        <label class="form-label marketplace-filter-label" for="filter-language">
            @include('marketplace.partials.filter-icon', ['name' => 'language'])
            Language
        </label>
        <select class="form-select" id="filter-language" name="language">
            <option value="">All languages</option>
            @foreach (['en' => 'English', 'es' => 'Spanish', 'fr' => 'French', 'de' => 'German', 'hi' => 'Hindi', 'pt' => 'Portuguese', 'ar' => 'Arabic'] as $code => $label)
                <option value="{{ $code }}" @selected(($filters['language'] ?? '') === $code)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="marketplace-filter-field marketplace-filter-field-link">
        <label class="form-label marketplace-filter-label" for="filter-link-type">
            @include('marketplace.partials.filter-icon', ['name' => 'link'])
            Link Type
        </label>
        <select class="form-select" id="filter-link-type" name="link_type">
            <option value="">Any type</option>
            <option value="dofollow" @selected(($filters['link_type'] ?? '') === 'dofollow')>Do-follow</option>
            <option value="nofollow" @selected(($filters['link_type'] ?? '') === 'nofollow')>No-follow</option>
            <option value="both" @selected(($filters['link_type'] ?? '') === 'both')>Both</option>
        </select>
    </div>

    <div class="marketplace-filter-field marketplace-filter-field-content">
        <label class="form-label marketplace-filter-label" for="filter-content">
            @include('marketplace.partials.filter-icon', ['name' => 'content'])
            Accepted Content
        </label>
        <select class="form-select" id="filter-content" name="accepted_content">
            <option value="">Any content</option>
            @foreach (['general', 'gaming', 'cbd', 'forex', 'crypto', 'loan', 'dating', 'adult', 'gambling'] as $content)
                <option value="{{ $content }}" @selected(($filters['accepted_content'] ?? '') === $content)>{{ str($content)->replace('_', ' ')->headline() }}</option>
            @endforeach
        </select>
    </div>

    <div class="marketplace-filter-field marketplace-filter-field-sort">
        <label class="form-label marketplace-filter-label" for="filter-sort">
            @include('marketplace.partials.filter-icon', ['name' => 'sort'])
            Sort By
        </label>
        <select class="form-select" id="filter-sort" name="sort">
            <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>Recommended</option>
            <option value="price_low" @selected(($filters['sort'] ?? '') === 'price_low')>Price: low to high</option>
            <option value="price_high" @selected(($filters['sort'] ?? '') === 'price_high')>Price: high to low</option>
            <option value="traffic_high" @selected(($filters['sort'] ?? '') === 'traffic_high')>Traffic: high to low</option>
            <option value="dr_high" @selected(($filters['sort'] ?? '') === 'dr_high')>DR: high to low</option>
            <option value="da_high" @selected(($filters['sort'] ?? '') === 'da_high')>DA: high to low</option>
            <option value="pa_high" @selected(($filters['sort'] ?? '') === 'pa_high')>PA: high to low</option>
            <option value="ur_high" @selected(($filters['sort'] ?? '') === 'ur_high')>UR: high to low</option>
        </select>
    </div>

    <div class="marketplace-filter-field marketplace-filter-field-actions marketplace-filter-actions">
        <button class="marketplace-filter-submit" type="submit">
            @include('marketplace.partials.filter-icon', ['name' => 'filter'])
            Apply Filters
        </button>
        <a class="marketplace-filter-clear" href="{{ $clearFiltersUrl }}">
            @include('marketplace.partials.filter-icon', ['name' => 'reset'])
            Clear Filters
        </a>
    </div>
</form>

@push('scripts')
    <script>
        (() => {
            const form = document.currentScript.closest('form') || document.querySelector('.marketplace-filter-card');
            if (!form) return;
            const priceInputs = form.querySelectorAll('[name="min_price"], [name="max_price"]');
            const currency = form.querySelector('[data-filter-currency]');
            const updateCurrencyRequirement = () => {
                currency.required = Array.from(priceInputs).some((input) => input.value !== '');
            };
            priceInputs.forEach((input) => input.addEventListener('input', updateCurrencyRequirement));
            updateCurrencyRequirement();
        })();
    </script>
@endpush
