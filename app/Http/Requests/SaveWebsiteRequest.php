<?php

namespace App\Http\Requests;

use App\Models\Website;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveWebsiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        if ($this->routeIs('publisher.websites.preview', 'admin.websites.preview')) {
            $websiteId = $this->input('existing_website_id');
            $website = is_numeric($websiteId) ? Website::find($websiteId) : null;

            if ($this->user()?->role->isSuperAdmin()) {
                return true;
            }

            return $website
                ? ($this->user()?->can('update', $website) ?? false)
                : ($this->user()?->can('create', Website::class) ?? false);
        }

        $website = $this->route('website');

        return $website instanceof Website
            ? $this->user()?->can('update', $website) ?? false
            : $this->user()?->can('create', Website::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('domain')) && $this->filled('domain')) {
            $this->merge(['domain' => strtolower(trim($this->input('domain')))]);
        }

        if (is_string($this->input('country_code')) && $this->filled('country_code')) {
            $this->merge(['country_code' => strtoupper(trim($this->input('country_code')))]);
        }

        if (is_string($this->input('domain')) && $this->filled('domain')) {
            $input = trim($this->input('domain'));
            if (preg_match('/^https?:\/\//i', $input)) {
                $parts = parse_url($input);
                if ($parts !== false && ($parts['path'] ?? '/') === '/' && ! array_key_exists('query', $parts) && ! array_key_exists('fragment', $parts)) {
                    $this->merge(['domain' => $parts['host'] ?? $input]);
                }
            }
        }

        $urls = $this->input('sample_post_urls', []);
        if (is_array($urls)) {
            $this->merge(['sample_post_urls' => array_values(array_filter($urls, fn ($url) => is_string($url) && trim($url) !== ''))]);
        }

    }

    public function rules(): array
    {
        $website = $this->route('website');
        if (! $website instanceof Website && $this->routeIs('publisher.websites.preview', 'admin.websites.preview')) {
            $websiteId = $this->input('existing_website_id');
            $website = is_numeric($websiteId) ? Website::find($websiteId) : null;
        }
        $isDraft = $this->input('action') === 'draft';
        $uniqueDomain = Rule::unique('websites', 'domain');

        if ($website instanceof Website) {
            $uniqueDomain->ignore($website->id);
        }

        return [
            'domain' => [
                'required',
                'string',
                'max:253',
                'regex:/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\\.)+[a-z]{2,63}$/i',
                $uniqueDomain,
            ],
            'existing_website_id' => ['nullable', 'integer', 'exists:websites,id'],
            'category_id' => ['nullable', 'integer', 'exists:website_categories,id'],
            'description' => ['nullable', 'string', 'max:10000'],
            'country_code' => ['nullable', 'string', 'size:2', 'alpha'],
            'language_code' => ['nullable', 'string', 'max:10', 'regex:/^[a-zA-Z]{2,3}(?:-[a-zA-Z0-9]{2,8})*$/'],
            'monthly_visitors' => ['nullable', 'integer', 'between:0,4294967295'],
            'organic_traffic' => ['nullable', 'integer', 'between:0,4294967295'],
            'domain_authority' => ['nullable', 'integer', 'between:0,100'],
            'domain_rating' => ['nullable', 'integer', 'between:0,100'],
            'spam_score' => ['nullable', 'integer', 'between:0,100'],
            'link_type' => ['nullable', Rule::in(['dofollow', 'nofollow', 'both'])],
            'max_links' => ['nullable', 'integer', 'between:1,100'],
            'min_word_count' => ['nullable', 'integer', 'between:1,50000'],
            'delivery_days' => ['nullable', 'integer', 'between:1,365'],
            'is_sponsored' => ['sometimes', 'boolean'],
            'writes_content' => ['sometimes', 'boolean'],
            'writing_included_in_guest_post_price' => ['sometimes', 'boolean'],
            'guest_post_enabled' => ['sometimes', 'boolean'],
            'link_insertion_enabled' => ['sometimes', 'boolean'],
            'guest_post_price' => ['nullable', ...($isDraft ? [] : ['required_without:link_insertion_price']), 'decimal:0,2', 'min:0.01', 'max:1000000'],
            'link_insertion_price' => ['nullable', ...($isDraft ? [] : ['required_without:guest_post_price']), 'decimal:0,2', 'min:0.01', 'max:1000000'],
            'article_writing_price' => ['nullable', 'decimal:0,2', 'min:0', 'max:1000000'],
            'grey_niches' => ['nullable', 'array:casino,cbd,forex,crypto,loan,dating'],
            'grey_niches.*' => ['required', 'array:enabled,price'],
            'grey_niches.*.enabled' => ['required', 'boolean'],
            'grey_niches.*.price' => ['nullable', 'decimal:0,2', 'min:0.01', 'max:1000000'],
            'sample_post_urls' => [$isDraft ? 'nullable' : 'required', 'array', ...($isDraft ? [] : ['min:1']), 'max:3'],
            'sample_post_urls.*' => [$isDraft ? 'nullable' : 'required', 'url:http,https', 'max:2048', 'distinct'],
            'special_requirements' => ['nullable', 'string', 'max:10000'],
            'action' => ['nullable', Rule::in(['draft', 'submit'])],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if (
                    $this->input('action') !== 'draft'
                    && $this->boolean('writes_content')
                    && ! $this->boolean('writing_included_in_guest_post_price')
                    && (! is_numeric($this->input('article_writing_price')) || (float) $this->input('article_writing_price') <= 0)
                ) {
                    $validator->errors()->add('article_writing_price', 'Enter a content writing price unless writing is included in the guest post price.');
                }

                $greyNiches = $this->input('grey_niches', []);
                foreach (is_array($greyNiches) ? $greyNiches : [] as $niche => $details) {
                    if (
                        is_array($details)
                        && $this->input('action') !== 'draft'
                        && filter_var($details['enabled'] ?? false, FILTER_VALIDATE_BOOLEAN)
                        && blank($details['price'] ?? null)
                    ) {
                        $validator->errors()->add("grey_niches.{$niche}.price", 'Enter a price for each enabled category.');
                    }
                }
            },
        ];
    }
}
