@extends('layouts.site')

@php($greyNicheLabels = ['gaming' => 'gaming / Betting', 'cbd' => 'CBD', 'forex' => 'Forex', 'crypto' => 'Crypto', 'loan' => 'Loan', 'dating' => 'Dating / Escort'])
@php($enabledGreyNiches = collect($website->grey_niche_pricing ?? [])->filter(fn ($niche) => ($niche['enabled'] ?? false) && isset($niche['price_cents'])))
@php($hasGuestPost = $website->guest_post_enabled && $website->guest_post_price_cents !== null)
@php($hasLinkInsertion = $website->link_insertion_enabled && $website->link_insertion_price_cents !== null)
@php($hasOrderableService = $hasGuestPost || $hasLinkInsertion || $enabledGreyNiches->isNotEmpty())
@php($offersContentWriting = $website->writes_content || $website->article_writing_price_cents !== null)

@section('title', $website->domain)
@section('meta_description', Str::limit($website->description ?: 'Publisher website listing for '.$website->domain, 155))

@section('content')
    <section class="page-hero">
        <div class="container">
            <a class="back-link" href="{{ route('marketplace.index') }}">&larr; Back to marketplace</a>
            <p class="eyebrow mt-3">Approved publisher website</p>
            <h1>{{ $website->domain }}</h1>
            <p>{{ $website->category?->name ?? 'Category not specified' }}@if($website->country_code) · {{ $website->country_code }}@endif</p>
        </div>
    </section>
    <section class="section-space">
        <div class="container detail-grid">
            <article class="detail-main">
                <div class="detail-panel">
                    <h2>About this website</h2>
                    <p>{{ $website->description ?: 'The publisher has not added a description yet.' }}</p>
                    <div class="metric-row metric-row-large">
                        <div><span>Domain Rating</span><strong>{{ $website->domain_rating ?? 'Not available' }}</strong></div>
                        <div><span>Domain Authority</span><strong>{{ $website->domain_authority ?? 'Not available' }}</strong></div>
                        <div><span>Spam Score (SS)</span><strong>{{ $website->spam_score !== null ? $website->spam_score.'%' : 'Not available' }}</strong></div>
                        <div><span>Monthly visitors (publisher-reported)</span><strong>{{ $website->monthly_visitors !== null ? number_format($website->monthly_visitors) : 'Not available' }}</strong></div>
                        <div><span>Ahrefs organic traffic/mo (publisher-reported)</span><strong>{{ $website->organic_traffic !== null ? number_format($website->organic_traffic) : 'Not available' }}</strong></div>
                        <div><span>Referring domains</span><strong>{{ $website->referring_domains !== null ? number_format($website->referring_domains) : 'Not available' }}</strong></div>
                    </div>
                    @if ($website->metrics_provider && $website->metrics_updated_at)
                        <p class="metric-source">Metrics from {{ $website->metrics_provider }} · updated {{ $website->metrics_updated_at->toDateString() }}</p>
                    @endif
                    <p class="metric-source">Traffic figures are publisher-reported and have not been independently verified by LINKMETRICS.</p>
                </div>
                <div class="detail-panel listing-public-details">
                    <h2>Website Details</h2>
                    <dl class="listing-public-grid">
                        <div><dt>Website</dt><dd><a href="https://{{ $website->domain }}" target="_blank" rel="noopener noreferrer">{{ $website->domain }}</a></dd></div>
                        <div><dt>Article language</dt><dd>{{ $website->language_code ? strtoupper($website->language_code) : 'Not specified' }}</dd></div>
                        <div><dt>Link type</dt><dd>{{ $website->link_type ? str($website->link_type)->headline() : 'Not specified' }}</dd></div>
                        <div><dt>Maximum links</dt><dd>{{ $website->max_links ?? 'Not specified' }}</dd></div>
                        <div><dt>Minimum word count</dt><dd>{{ $website->min_word_count ? number_format($website->min_word_count).' words' : 'Not specified' }}</dd></div>
                        <div><dt>Delivery time</dt><dd>{{ $website->delivery_days ? $website->delivery_days.' days' : 'Not specified' }}</dd></div>
                        <div><dt>Marked as sponsored</dt><dd>{{ $website->is_sponsored ? 'Yes' : 'No' }}</dd></div>
                        <div><dt>Content writing</dt><dd>{{ $offersContentWriting ? 'Available'.($website->writing_included_in_guest_post_price ? ' — included in guest post price' : '') : 'Not available' }}</dd></div>
                        @if ($offersContentWriting && $website->article_writing_price_cents !== null)
                            <div><dt>Content writing price</dt><dd>{{ $website->writing_included_in_guest_post_price ? 'Included with guest post' : $website->currency.' '.number_format($website->article_writing_price_cents / 100, 2) }}</dd></div>
                        @endif
                    </dl>
                    @if ($website->sample_post_urls)
                        <h3 class="h5 mt-4">Sample posts</h3>
                        <ul class="sample-post-links">
                            @foreach ($website->sample_post_urls as $sampleUrl)
                                <li><a href="{{ $sampleUrl }}" target="_blank" rel="noopener noreferrer">{{ $sampleUrl }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                    @if ($website->special_requirements)
                        <h3 class="h5 mt-4">Notes &amp; special requirements</h3>
                        <p class="listing-special-requirements">{{ $website->special_requirements }}</p>
                    @endif
                </div>
            </article>
            <aside class="detail-panel price-panel">
                <span class="verified-badge"><span aria-hidden="true">✓</span> Approved listing</span>
                <h2>Available services</h2>
                @if ($website->guest_post_price_cents !== null)
                    <p class="price-line"><span>Guest post</span><strong>{{ $website->currency }} {{ number_format($website->guest_post_price_cents / 100, 2) }}</strong></p>
                @endif
                @if ($offersContentWriting && $website->article_writing_price_cents !== null)
                    <p class="price-line"><span>Article writing add-on</span><strong>{{ $website->writing_included_in_guest_post_price ? 'Included' : $website->currency.' '.number_format($website->article_writing_price_cents / 100, 2) }}</strong></p>
                @endif
                @if ($website->link_insertion_price_cents !== null)
                    <p class="price-line"><span>Link insertion</span><strong>{{ $website->currency }} {{ number_format($website->link_insertion_price_cents / 100, 2) }}</strong></p>
                @endif
                @foreach ($enabledGreyNiches as $niche => $details)
                    <p class="price-line"><span>{{ $greyNicheLabels[$niche] ?? str($niche)->headline() }}</span><strong>{{ $website->currency }} {{ number_format($details['price_cents'] / 100, 2) }}</strong></p>
                @endforeach
                @if (! $hasOrderableService)
                    <p>Pricing has not been added yet.</p>
                @endif
                @include('marketplace.partials.publisher-qr-code', [
                    'qrCode' => $website->publisher->customQrCode,
                    'publisherName' => $website->publisher->name,
                    'panelClass' => 'detail-panel publisher-qr-code-panel',
                ])
                @auth
                    @if (auth()->user()->role === \App\Enums\UserRole::Advertiser)
                        @if ($hasOrderableService)
                            @if (session('payment-error'))
                                <div class="alert alert-danger mt-3" role="alert">{{ session('payment-error') }}</div>
                            @endif
                            <form method="POST" action="{{ route('advertiser.checkout.store', $website) }}" class="mt-3" enctype="multipart/form-data" data-guest-post-checkout>
                                @csrf
                                <label for="checkout-project-name">Project name <span class="optional-label">optional</span></label>
                                <input id="checkout-project-name" type="text" name="project_name" class="form-control" maxlength="255" placeholder="e.g. Spring campaign">
                                <label for="checkout-service">Service</label>
                                <select id="checkout-service" name="service" class="form-control" required>
                                        @if ($hasGuestPost)
                                        <option value="guest_post">Guest post</option>
                                    @endif
                                        @if ($hasLinkInsertion)
                                        <option value="link_insertion">Link insertion</option>
                                    @endif
                                        @if (! $hasGuestPost)
                                            <option value="guest_post" disabled>Guest post — unavailable</option>
                                        @endif
                                        @if (! $hasLinkInsertion)
                                            <option value="link_insertion" disabled title="Ye publisher abhi link insertion accept nahi karta">Link insertion — unavailable</option>
                                        @endif
                                    @foreach ($enabledGreyNiches as $niche => $details)
                                        <option value="grey_{{ $niche }}">{{ $greyNicheLabels[$niche] ?? str($niche)->headline() }}</option>
                                    @endforeach
                                </select>
                                @if ($website->guest_post_price_cents !== null)
                                    <div class="mt-3" data-article-option-section hidden>
                                        <label for="article-option">Guest post article</label>
                                        <select id="article-option" name="article_option" class="form-control" data-article-option required>
                                            <option value="">Choose an article option</option>
                                            <option value="own_article">I Will Provide My Own Article</option>
                                            @if ($offersContentWriting)
                                                <option value="writing_required">Article Writing Required{{ $website->writing_included_in_guest_post_price ? ' (included)' : ' (+ '.$website->currency.' '.number_format(($website->article_writing_price_cents ?? 0) / 100, 2).')' }}</option>
                                            @endif
                                        </select>
                                    </div>
                                    <fieldset class="mt-3" data-own-article-fields hidden>
                                        <legend class="h5">Your article</legend>
                                        <label for="article-title">Article Title</label>
                                        <input id="article-title" type="text" name="article_title" class="form-control" maxlength="255" data-article-field>
                                        <label for="article-content-editor" class="mt-3">Article Content</label>
                                        <div class="article-editor-toolbar" role="toolbar" aria-label="Article formatting">
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-editor-command="bold"><strong>B</strong></button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-editor-command="italic"><em>I</em></button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-editor-command="insertUnorderedList">Bulleted list</button>
                                            <button type="button" class="btn btn-sm btn-outline-secondary" data-editor-command="insertOrderedList">Numbered list</button>
                                        </div>
                                        <div id="article-content-editor" class="form-control article-content-editor" contenteditable="true" role="textbox" aria-multiline="true" data-article-editor></div>
                                        <textarea name="article_content" hidden data-article-content></textarea>
                                        <small class="form-hint">Add your content here or upload a DOC, DOCX, or PDF file.</small>
                                        <label for="article-document" class="mt-3">Upload Article (DOC, DOCX, PDF)</label>
                                        <input id="article-document" type="file" name="article_document" class="form-control" accept=".doc,.docx,.pdf" data-article-field>
                                        <label for="featured-image" class="mt-3">Featured Image</label>
                                        <input id="featured-image" type="file" name="featured_image" class="form-control" accept=".jpg,.jpeg,.png,.webp" data-article-field>
                                        <label for="article-target-url" class="mt-3">Target URL</label>
                                        <input id="article-target-url" type="url" name="target_url" class="form-control" maxlength="2048" placeholder="https://example.com/page" data-article-field>
                                        <label for="article-anchor-text" class="mt-3">Anchor Text</label>
                                        <input id="article-anchor-text" type="text" name="anchor_text" class="form-control" maxlength="255" data-article-field>
                                        <label for="article-special-instructions" class="mt-3">Special Instructions</label>
                                        <textarea id="article-special-instructions" name="special_instructions" class="form-control" rows="3" maxlength="5000" data-article-field></textarea>
                                    </fieldset>
                                @endif
                                <fieldset class="mt-3" data-guest-post-extra-fields hidden>
                                    <legend class="h5">Guest post details</legend>
                                    <label for="second-target-url">Second link URL <span class="optional-label">optional</span></label>
                                    <input id="second-target-url" type="url" name="second_target_url" class="form-control" maxlength="2048" placeholder="https://example.com/second-page" data-guest-field>
                                    <label for="second-anchor-text" class="mt-3">Second anchor text <span class="optional-label">optional</span></label>
                                    <input id="second-anchor-text" type="text" name="second_anchor_text" class="form-control" maxlength="255" data-guest-field>
                                    <label for="keywords" class="mt-3">Keywords</label>
                                    <input id="keywords" type="text" name="keywords" class="form-control" maxlength="5000" placeholder="primary keyword, secondary keyword" data-guest-field>
                                    <label for="content-guidelines" class="mt-3">Content guidelines</label>
                                    <textarea id="content-guidelines" name="content_guidelines" class="form-control" rows="4" maxlength="10000" placeholder="Tone, word count, prohibited topics..." data-guest-field></textarea>
                                    <label class="mt-3 d-flex align-items-start gap-2">
                                        <input type="checkbox" name="placement_rules_accepted" value="1" data-guest-field>
                                        <span>Content placement rules maan leta hu</span>
                                    </label>
                                </fieldset>
                                <fieldset class="mt-3" data-link-insertion-fields hidden>
                                    <legend class="h5">Link insertion details</legend>
                                    <label for="published-post-url">Published post URL</label>
                                    <input id="published-post-url" type="url" name="published_post_url" class="form-control" maxlength="2048" placeholder="https://website.com/published-post" data-link-field>
                                    <label for="old-sentence" class="mt-3">Old sentence</label>
                                    <textarea id="old-sentence" name="old_sentence" class="form-control" rows="3" maxlength="5000" data-link-field></textarea>
                                    <label for="new-sentence" class="mt-3">New sentence with link</label>
                                    <textarea id="new-sentence" name="new_sentence" class="form-control" rows="3" maxlength="5000" data-link-field></textarea>
                                    <label for="link-anchor-text" class="mt-3">Anchor text</label>
                                    <input id="link-anchor-text" type="text" name="anchor_text" class="form-control" maxlength="255" data-link-field>
                                    <label for="link-target-url" class="mt-3">Target URL</label>
                                    <input id="link-target-url" type="url" name="destination_url" class="form-control" maxlength="2048" placeholder="https://example.com/page" data-link-target>
                                </fieldset>
                                @if (strtoupper($website->currency) === 'INR')
                                    <label for="checkout-gateway" class="mt-3">Payment method</label>
                                    <select id="checkout-gateway" name="payment_gateway" class="form-control" required>
                                        <option value="manual_upi">Manual UPI (admin verification required)</option>
                                        <option value="razorpay">Razorpay (Card, UPI, wallet)</option>
                                        <option value="stripe">Credit or debit card (Stripe)</option>
                                    </select>
                                    <div class="form-check mt-2">
                                        <input class="form-check-input" id="use-wallet" type="checkbox" name="use_wallet" value="1">
                                        <label class="form-check-label" for="use-wallet">Use available wallet balance first. If it does not cover the full order, pay the remainder with the selected method.</label>
                                    </div>
                                @else
                                    <input type="hidden" name="payment_gateway" value="stripe">
                                @endif
                                <div data-destination-url>
                                    <label for="checkout-destination-url" class="mt-3">Destination URL</label>
                                    <input id="checkout-destination-url" type="url" name="destination_url" class="form-control" maxlength="2048" placeholder="https://example.com/page">
                                </div>
                                <label for="checkout-brief" class="mt-3">Campaign brief</label>
                                <textarea id="checkout-brief" name="brief" class="form-control" rows="4" maxlength="5000" placeholder="Add publication requirements or campaign notes"></textarea>
                                <button class="btn btn-primary w-100 mt-3" type="submit">Continue to secure checkout</button>
                            </form>
                        @endif
                    @else
                        <a class="btn btn-primary w-100" href="{{ route('register', ['role' => 'advertiser']) }}">Switch to an advertiser account to order</a>
                    @endif
                @else
                    <a class="btn btn-primary w-100" href="{{ route('register', ['role' => 'advertiser']) }}">Create an advertiser account to order</a>
                @endauth
                <p class="detail-note">Secure payment processing is provided by Stripe{{ strtoupper($website->currency) === 'INR' ? ' or Razorpay' : '' }}.</p>
            </aside>
        </div>
    </section>
    @auth
        @if (auth()->user()->role === \App\Enums\UserRole::Advertiser && $hasOrderableService)
            <script>
                (() => {
                    const form = document.querySelector('[data-guest-post-checkout]');
                    if (!form) return;
                    const service = form.querySelector('#checkout-service');
                    const optionSection = form.querySelector('[data-article-option-section]');
                    const option = form.querySelector('[data-article-option]');
                    const ownFields = form.querySelector('[data-own-article-fields]');
                    const guestExtra = form.querySelector('[data-guest-post-extra-fields]');
                    const linkFields = form.querySelector('[data-link-insertion-fields]');
                    const destination = form.querySelector('[data-destination-url]');
                    const editor = form.querySelector('[data-article-editor]');
                    const content = form.querySelector('[data-article-content]');

                    const updateFields = () => {
                        const isGuestPost = service.value === 'guest_post';
                        const isLinkInsertion = service.value === 'link_insertion';
                        if (optionSection) optionSection.hidden = !isGuestPost;
                        if (option) option.disabled = !isGuestPost;
                        destination.hidden = (isGuestPost && option?.value === 'own_article') || isLinkInsertion;
                        destination.querySelectorAll('input').forEach((field) => {
                            field.disabled = destination.hidden;
                        });
                        if (ownFields) {
                            ownFields.hidden = !isGuestPost || option?.value !== 'own_article';
                            ownFields.querySelectorAll('[data-article-field]').forEach((field) => {
                                field.disabled = ownFields.hidden;
                            });
                        }
                        if (guestExtra) {
                            guestExtra.hidden = !isGuestPost;
                            guestExtra.querySelectorAll('[data-guest-field]').forEach((field) => {
                                field.disabled = guestExtra.hidden;
                            });
                            guestExtra.querySelector('[name="placement_rules_accepted"]')?.toggleAttribute('required', isGuestPost);
                        }
                        if (linkFields) {
                            linkFields.hidden = isGuestPost || service.value === 'grey_' || service.value === '';
                            linkFields.querySelectorAll('[data-link-field], [data-link-target]').forEach((field) => {
                                field.disabled = linkFields.hidden;
                                if (!linkFields.hidden) field.toggleAttribute('required', field.required || ['published_post_url', 'old_sentence', 'new_sentence'].includes(field.name));
                            });
                        }
                    };
                    service.addEventListener('change', updateFields);
                    option?.addEventListener('change', updateFields);
                    if (editor && content) {
                        form.querySelectorAll('[data-editor-command]').forEach((button) => {
                            button.addEventListener('click', () => {
                                editor.focus();
                                document.execCommand(button.dataset.editorCommand, false);
                            });
                        });
                        form.addEventListener('submit', () => {
                            content.value = editor.innerHTML;
                        });
                    }
                    updateFields();
                })();
            </script>
        @endif
    @endauth
@endsection
