<?php

namespace App\Services;

use App\Models\Website;
use App\Models\WebsiteCategory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class WebsiteMarketplaceQuery
{
    public function validateFilters(Request $request): array
    {
        return $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:120'],
            'country' => ['nullable', 'string', 'size:2', 'alpha'],
            'language' => ['nullable', 'string', 'max:10'],
            'min_dr' => ['nullable', 'integer', 'between:0,100'],
            'min_da' => ['nullable', 'integer', 'between:0,100'],
            'min_pa' => ['nullable', 'integer', 'between:0,100'],
            'min_ur' => ['nullable', 'integer', 'between:0,100'],
            'min_traffic' => ['nullable', 'integer', 'min:0'],
            'min_price' => ['nullable', 'integer', 'between:0,100000000'],
            'max_price' => ['nullable', 'integer', 'between:0,100000000'],
            'currency' => ['nullable', 'required_with:min_price,max_price', 'string', 'size:3', 'alpha'],
            'service' => ['nullable', Rule::in(['guest_post', 'link_insertion'])],
            'link_type' => ['nullable', Rule::in(['dofollow', 'nofollow', 'both'])],
            'accepted_content' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(['newest', 'price_low', 'price_high', 'dr_high', 'da_high', 'pa_high', 'ur_high', 'traffic_high'])],
        ]);
    }

    public function build(array $filters): Builder
    {
        $priceColumn = ($filters['service'] ?? null) === 'link_insertion'
            ? 'link_insertion_price_cents'
            : 'guest_post_price_cents';

        return Website::approved()
            ->with(['category', 'publisher'])
            ->when($filters['q'] ?? null, function (Builder $query, string $term) {
                $query->where(function (Builder $query) use ($term) {
                    $query->where('domain', 'like', '%'.$term.'%')
                        ->orWhere('description', 'like', '%'.$term.'%');
                });
            })
            ->when($filters['category'] ?? null, function (Builder $query, string $slug) {
                $query->whereHas('category', fn (Builder $category) => $category->where('slug', $slug));
            })
            ->when($filters['country'] ?? null, fn (Builder $query, string $country) => $query->where('country_code', strtoupper($country)))
            ->when($filters['language'] ?? null, fn (Builder $query, string $language) => $query->where('language_code', strtolower($language)))
            ->when($filters['currency'] ?? null, fn (Builder $query, string $currency) => $query->where('currency', strtoupper($currency)))
            ->when($filters['link_type'] ?? null, fn (Builder $query, string $type) => $query->where('link_type', $type))
            ->when($filters['accepted_content'] ?? null, function (Builder $query, string $content) {
                $query->where(function (Builder $query) use ($content) {
                    $query->whereJsonContains('accepted_categories', $content);

                    if ($content === 'general') {
                        $query->orWhereNull('accepted_categories')->orWhere('accepted_categories', '[]');
                    }
                });
            })
            ->when(isset($filters['min_dr']), fn (Builder $query) => $query->where('domain_rating', '>=', $filters['min_dr']))
            ->when(isset($filters['min_da']), fn (Builder $query) => $query->where('domain_authority', '>=', $filters['min_da']))
            ->when(isset($filters['min_pa']), fn (Builder $query) => $query->where('seo_metrics->moz->metrics->page_authority', '>=', (int) $filters['min_pa']))
            ->when(isset($filters['min_ur']), fn (Builder $query) => $query->where('seo_metrics->ahrefs->metrics->url_rating', '>=', (int) $filters['min_ur']))
            ->when(isset($filters['min_traffic']), fn (Builder $query) => $query->where('organic_traffic', '>=', $filters['min_traffic']))
            ->when(isset($filters['min_price']) || isset($filters['max_price']), function (Builder $query) use ($filters, $priceColumn) {
                $query->where('currency', strtoupper($filters['currency']))
                    ->whereNotNull($priceColumn)
                    ->when(($filters['service'] ?? null) === 'guest_post', fn (Builder $query) => $query->where('guest_post_enabled', true))
                    ->when(($filters['service'] ?? null) === 'link_insertion', fn (Builder $query) => $query->where('link_insertion_enabled', true))
                    ->when(isset($filters['min_price']), fn (Builder $query) => $query->where($priceColumn, '>=', $filters['min_price'] * 100))
                    ->when(isset($filters['max_price']), fn (Builder $query) => $query->where($priceColumn, '<=', $filters['max_price'] * 100));
            })
            ->when(($filters['service'] ?? null) === 'guest_post', fn (Builder $query) => $query->where('guest_post_enabled', true)->whereNotNull('guest_post_price_cents'))
            ->when(($filters['service'] ?? null) === 'link_insertion', fn (Builder $query) => $query->where('link_insertion_enabled', true)->whereNotNull('link_insertion_price_cents'))
            ->when(($filters['sort'] ?? 'newest') === 'price_low', fn (Builder $query) => $query->orderBy($priceColumn))
            ->when(($filters['sort'] ?? null) === 'price_high', fn (Builder $query) => $query->orderByDesc($priceColumn))
            ->when(($filters['sort'] ?? null) === 'dr_high', fn (Builder $query) => $query->orderByDesc('domain_rating'))
            ->when(($filters['sort'] ?? null) === 'da_high', fn (Builder $query) => $query->orderByDesc('domain_authority'))
            ->when(($filters['sort'] ?? null) === 'pa_high', fn (Builder $query) => $query->orderByDesc('seo_metrics->moz->metrics->page_authority'))
            ->when(($filters['sort'] ?? null) === 'ur_high', fn (Builder $query) => $query->orderByDesc('seo_metrics->ahrefs->metrics->url_rating'))
            ->when(($filters['sort'] ?? null) === 'traffic_high', fn (Builder $query) => $query->orderByDesc('organic_traffic'))
            ->when(($filters['sort'] ?? 'newest') === 'newest', fn (Builder $query) => $query->latest('id'));
    }

    public function listing(array $filters, int $perPage = 12): array
    {
        $query = $this->build($filters);

        if (auth()->check()) {
            $websites = $query->paginate($perPage)->withQueryString();

            return [
                'websites' => $websites,
                'matchedWebsiteCount' => $websites->total(),
                'guestLimitReached' => false,
            ];
        }

        $matchedWebsiteCount = (clone $query)->count();
        $websites = $query->limit(5)->get();

        return [
            'websites' => $websites,
            'matchedWebsiteCount' => $matchedWebsiteCount,
            'guestLimitReached' => $matchedWebsiteCount > $websites->count(),
        ];
    }

    public function categories()
    {
        return WebsiteCategory::query()->orderBy('name')->get();
    }

    public function currencies()
    {
        return Website::approved()->distinct()->orderBy('currency')->pluck('currency');
    }
}
