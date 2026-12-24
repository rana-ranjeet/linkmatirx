<?php

namespace App\Http\Controllers\Publisher;

use App\Exceptions\WebsiteVerificationException;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveWebsiteRequest;
use App\Models\SeoMetricFetch;
use App\Models\Website;
use App\Models\WebsiteCategory;
use App\Services\SeoMetricFetchService;
use App\Services\WebsiteDomainNormalizer;
use App\Services\WebsiteOwnershipVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class WebsiteController extends Controller
{
    public function index(Request $request): View
    {
        $websites = Website::where('publisher_id', $request->user()->id)
            ->with('category')
            ->latest()
            ->paginate(10);

        return view('publisher.websites.index', compact('websites'));
    }

    public function create(): View
    {
        $this->authorize('create', Website::class);

        return view('publisher.websites.form', [
            'website' => new Website,
            'categories' => WebsiteCategory::orderBy('name')->get(),
            'formAction' => route('publisher.websites.store'),
            'formMethod' => 'POST',
        ]);
    }

    public function checkAndFetch(
        Request $request,
        WebsiteDomainNormalizer $normalizer,
        SeoMetricFetchService $fetches,
    ): JsonResponse {
        $validated = $request->validate([
            'domain' => ['required', 'string', 'max:2048'],
        ]);
        $domain = $normalizer->normalize($validated['domain']);

        if ($domain === null) {
            throw ValidationException::withMessages([
                'domain' => 'Enter a valid website domain or homepage URL.',
            ]);
        }

        if (Website::query()->where('domain', $domain)->exists()) {
            return response()->json([
                'registered' => true,
                'message' => 'This domain is already registered in LinkMetrics.',
            ], 409);
        }

        $fetch = $fetches->request($domain, $request->user()->id);

        return response()->json($fetch->clientPayload(), 202);
    }

    public function fetchStatus(Request $request, string $fetchUuid): JsonResponse
    {
        $fetch = SeoMetricFetch::query()->where('uuid', $fetchUuid)->firstOrFail();
        $isAdmin = $request->user()->role->isSuperAdmin();
        $ownsWebsite = $fetch->website_id !== null
            && Website::query()
                ->whereKey($fetch->website_id)
                ->where('publisher_id', $request->user()->id)
                ->exists();

        abort_unless($isAdmin || $fetch->requested_by === $request->user()->id || $ownsWebsite, 403);

        return response()->json($fetch->clientPayload());
    }

    public function store(SaveWebsiteRequest $request, SeoMetricFetchService $fetches): RedirectResponse
    {
        $website = Website::create($this->attributes($request->validated()) + [
            'publisher_id' => $request->user()->id,
            'status' => ($request->validated('action') ?? 'submit') === 'draft' ? 'draft' : 'pending',
        ]);

        if ($website->status !== 'draft') {
            $fetches->request($website->domain, $request->user()->id, $website);
        }

        return redirect()->route('publisher.websites.edit', $website)
            ->with('status', $website->status === 'draft' ? 'Website saved as a draft.' : 'Website submitted for review.');
    }

    public function edit(Request $request, Website $website): View
    {
        $this->authorize('update', $website);
        $routePrefix = $this->routePrefix($request);

        return view('publisher.websites.form', [
            'website' => $website,
            'seoHistory' => $website->seoMetricSnapshots()->latest('analyzed_at')->limit(25)->get(),
            'currentSeoFetch' => SeoMetricFetch::query()->where('domain', $website->domain)->first(),
            'categories' => WebsiteCategory::orderBy('name')->get(),
            'formAction' => route($routePrefix.'.update', $website),
            'formMethod' => 'PUT',
            'formRoutePrefix' => $routePrefix,
        ]);
    }

    public function update(SaveWebsiteRequest $request, Website $website, SeoMetricFetchService $fetches): RedirectResponse
    {
        $domainChanged = $website->domain !== $request->validated('domain');
        $wasDraft = $website->status === 'draft';

        if ($domainChanged) {
            $website->verification_token = bin2hex(random_bytes(32));
        }

        $website->update($this->attributes($request->validated(), $website) + [
            'status' => ($request->validated('action') ?? 'submit') === 'draft' ? 'draft' : 'pending',
            'reviewed_by' => null,
            'reviewed_at' => null,
            'moderation_note' => null,
            ...($domainChanged ? [
                'verification_status' => 'pending',
                'verified_at' => null,
                'last_verification_attempt_at' => null,
                'verification_override_by' => null,
                'verification_override_at' => null,
                'verification_override_reason' => null,
            ] : []),
            ...($domainChanged ? [
                'seo_metrics' => null,
                'seo_analysis_status' => 'pending',
                'seo_analyzed_at' => null,
            ] : []),
        ]);

        $hasMetricFetch = SeoMetricFetch::query()->where('domain', $website->domain)->exists();
        if ($website->status !== 'draft' && ($domainChanged || $wasDraft || ! $hasMetricFetch)) {
            $fetches->request($website->domain, $request->user()->id, $website);
        }

        $routePrefix = $this->routePrefix($request);

        return redirect()->route($routePrefix.'.edit', $website)
            ->with('status', $website->status === 'draft' ? 'Website saved as a draft.' : 'Website changes submitted for review.');
    }

    public function preview(SaveWebsiteRequest $request): View
    {
        $website = new Website;
        $website->fill($this->attributes($request->validated()));
        $website->currency = 'USD';
        $website->setRelation('category', $website->category_id ? WebsiteCategory::find($website->category_id) : null);

        return view('marketplace.preview', compact('website'));
    }

    public function refreshSeo(Request $request, Website $website, SeoMetricFetchService $fetches): RedirectResponse
    {
        $this->authorize('update', $website);
        $fetches->request($website->domain, $request->user()->id, $website, true);

        return redirect()->route($this->routePrefix($request).'.edit', $website)
            ->with('status', 'SEO metrics refresh queued.');
    }

    public function verify(Request $request, Website $website, WebsiteOwnershipVerifier $verifier): RedirectResponse
    {
        $this->authorize('update', $website);

        if ($website->verification_status === 'verified') {
            return redirect()->route($this->routePrefix($request).'.edit', $website)
                ->with('status', 'This website is already verified.');
        }

        $available = DB::transaction(function () use ($website) {
            $lockedWebsite = Website::query()->lockForUpdate()->findOrFail($website->id);

            if (
                $lockedWebsite->last_verification_attempt_at
                && $lockedWebsite->last_verification_attempt_at->isAfter(now()->subSeconds(60))
            ) {
                return false;
            }

            $lockedWebsite->update(['last_verification_attempt_at' => now()]);

            return true;
        });

        if (! $available) {
            return redirect()->route($this->routePrefix($request).'.edit', $website)
                ->with('error', 'Please wait at least 60 seconds before trying website verification again.');
        }

        $website->refresh();

        try {
            $verifier->verify($website);
        } catch (WebsiteVerificationException $exception) {
            $website->update([
                'verification_status' => 'failed',
                'verified_at' => null,
            ]);

            return redirect()->route($this->routePrefix($request).'.edit', $website)
                ->with('error', $exception->getMessage());
        }

        $website->update([
            'verification_status' => 'verified',
            'verified_at' => now(),
        ]);

        return redirect()->route($this->routePrefix($request).'.edit', $website)
            ->with('status', 'Website ownership verified successfully.');
    }

    public function updateAvailability(Request $request, Website $website): RedirectResponse
    {
        $this->authorize('update', $website);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        if ($website->status !== 'approved') {
            throw ValidationException::withMessages([
                'is_active' => 'Only approved listings can be paused or made available.',
            ]);
        }

        if (
            $request->boolean('is_active')
            && $website->verification_status !== 'verified'
            && $website->verification_override_at === null
        ) {
            throw ValidationException::withMessages([
                'is_active' => 'Verify website ownership or ask an administrator to record an explicit override before making this listing available.',
            ]);
        }

        $website->update(['is_active' => $request->boolean('is_active')]);

        return redirect()->route('publisher.websites.index')
            ->with('status', $website->is_active ? 'Your listing is available in the marketplace.' : 'Your listing has been paused.');
    }

    private function attributes(array $data, ?Website $existing = null): array
    {
        $attributes = [
            'domain' => $data['domain'],
            'currency' => 'USD',
            'category_id' => $data['category_id'] ?? null,
            'description' => $data['description'] ?? null,
            'language_code' => $data['language_code'] ?? null,
            'monthly_visitors' => $data['monthly_visitors'] ?? null,
            'organic_traffic' => $data['organic_traffic'] ?? null,
            'domain_authority' => $data['domain_authority'] ?? null,
            'domain_rating' => $data['domain_rating'] ?? null,
            'page_authority' => $data['page_authority'] ?? null,
            'url_rating' => $data['url_rating'] ?? null,
            'backlinks' => $data['backlinks'] ?? null,
            'organic_keywords' => $data['organic_keywords'] ?? null,
            'referring_domains' => $data['referring_domains'] ?? null,
            'spam_score' => $data['spam_score'] ?? null,
            'link_type' => $data['link_type'] ?? null,
            'max_links' => $data['max_links'] ?? null,
            'min_word_count' => $data['min_word_count'] ?? null,
            'delivery_days' => $data['delivery_days'] ?? null,
            'is_sponsored' => (bool) ($data['is_sponsored'] ?? false),
            'writes_content' => (bool) ($data['writes_content'] ?? false),
            'writing_included_in_guest_post_price' => ! empty($data['writes_content']) && (bool) ($data['writing_included_in_guest_post_price'] ?? false),
            'guest_post_price_cents' => $this->toMinorUnits($data['guest_post_price'] ?? null),
            'link_insertion_price_cents' => $this->toMinorUnits($data['link_insertion_price'] ?? null),
            'guest_post_enabled' => (bool) ($data['guest_post_enabled'] ?? false),
            'link_insertion_enabled' => (bool) ($data['link_insertion_enabled'] ?? false),
            'article_writing_price_cents' => ! empty($data['writes_content'])
                ? $this->toMinorUnits($data['article_writing_price'] ?? null)
                : null,
            'special_requirements' => $data['special_requirements'] ?? null,
            ... (array_key_exists('country_code', $data) ? ['country_code' => $data['country_code']] : []),
        ];

        if (array_key_exists('grey_niches', $data)) {
            $attributes['grey_niche_pricing'] = [];
            foreach ($data['grey_niches'] as $name => $niche) {
                $attributes['grey_niche_pricing'][$name] = [
                    'enabled' => filter_var($niche['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
                    'price_cents' => $this->toMinorUnits($niche['price'] ?? null),
                ];
            }
        }

        if (array_key_exists('sample_post_urls', $data)) {
            $attributes['sample_post_urls'] = $data['sample_post_urls'] ?: [];
        }

        $sourceMap = $existing?->seo_metric_sources ?? [];
        $fetchedMetrics = SeoMetricFetch::query()
            ->where('domain', $data['domain'])
            ->latest('id')
            ->first()?->metrics ?? [];
        foreach ([
            'domain_authority',
            'page_authority',
            'domain_rating',
            'url_rating',
            'spam_score',
            'organic_traffic',
            'backlinks',
            'referring_domains',
            'organic_keywords',
        ] as $field) {
            $value = $data[$field] ?? null;
            if ($value === null) {
                unset($sourceMap[$field]);
            } elseif ($existing === null) {
                $sourceMap[$field] = data_get($fetchedMetrics, $field) !== null
                    && $value == data_get($fetchedMetrics, $field)
                    ? 'api'
                    : 'manual';
            } elseif ($existing->{$field} != $value) {
                $sourceMap[$field] = 'manual';
            } elseif (! isset($sourceMap[$field])) {
                $sourceMap[$field] = 'manual';
            }
        }
        $attributes['seo_metric_sources'] = $sourceMap;

        return $attributes;
    }

    private function toMinorUnits(?string $amount): ?int
    {
        if ($amount === null || $amount === '') {
            return null;
        }

        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function routePrefix(Request $request): string
    {
        return $request->routeIs('admin.websites.*') ? 'admin.websites' : 'publisher.websites';
    }
}
