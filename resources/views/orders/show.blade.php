@extends('layouts.site')

@section('title', 'Order #'.$order->id.' conversation')

@section('content')
    @php
        $otherParty = $isPublisher ? $order->advertiser : $order->publisher;
        $canSend = ! in_array($order->status, ['completed', 'canceled', 'cancelled', 'refunded'], true);
    @endphp
    <section class="order-chat-page">
        <a class="order-back-link" href="{{ route($isPublisher ? 'publisher.orders.index' : 'advertiser.orders.index') }}">← Back to orders</a>
        <div class="order-chat-heading">
            <div class="order-chat-site-avatar" aria-hidden="true">{{ strtoupper(substr($order->website->domain, 0, 1)) }}</div>
            <div class="order-chat-title">
                <p class="eyebrow">Order #{{ $order->id }} · {{ str($order->service)->replace('_', ' ')->headline() }}</p>
                <h1>{{ $order->website->domain }}</h1>
                <p>Conversation with {{ $otherParty->name }}</p>
            </div>
            <span class="order-status-pill">{{ str($order->status)->headline() }}</span>
        </div>

        <div class="order-chat-layout">
            <section class="order-chat-card" aria-label="Order conversation">
                <div class="order-chat-toolbar">
                    <div><strong>Order conversation</strong><span>Private between the buyer and assigned publisher</span></div>
                    <span class="chat-live-indicator"><i aria-hidden="true"></i> Updates automatically</span>
                </div>
                <div class="chat-history-controls">
                    <button class="chat-load-older" type="button" data-load-older hidden>Load earlier messages</button>
                </div>
                <div class="chat-messages" data-chat-messages role="log" aria-live="polite" aria-relevant="additions text">
                    <div class="chat-loading" data-chat-loading>Loading conversation…</div>
                </div>
                <div class="chat-error" data-chat-error role="alert" hidden></div>
                @if ($canSend)
                    <form class="chat-compose" data-chat-form enctype="multipart/form-data">
                        @csrf
                        <label class="visually-hidden" for="chat-message">Write a message</label>
                        <textarea id="chat-message" name="body" rows="2" maxlength="5000" placeholder="Write a message about this order…" data-chat-body></textarea>
                        <div class="chat-compose-bottom">
                            <label class="chat-attachment-button">
                                <span aria-hidden="true">＋</span> Attach file
                                <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx" data-chat-attachment>
                            </label>
                            <span class="chat-attachment-name" data-attachment-name></span>
                            <button class="btn btn-primary" type="submit" data-chat-send>Send message</button>
                        </div>
                        <small>Images, PDF, DOC or DOCX · Maximum 10 MB</small>
                    </form>
                @else
                    <div class="chat-closed-notice">This order is {{ str($order->status)->headline() }}. The conversation is read-only.</div>
                @endif
            </section>

            <aside class="order-chat-details">
                <article class="order-detail-card">
                    <p class="eyebrow">Order details</p>
                    <dl>
                        <div><dt>Website</dt><dd>{{ $order->website->domain }}</dd></div>
                        <div><dt>Service</dt><dd>{{ str($order->service)->replace('_', ' ')->headline() }}</dd></div>
                        <div><dt>Status</dt><dd>{{ str($order->status)->headline() }}</dd></div>
                        <div><dt>Placed</dt><dd><time data-local-time data-local-date datetime="{{ $order->created_at->toIso8601String() }}">{{ $order->created_at->format('M j, Y') }} UTC</time></dd></div>
                        @if ($order->destination_url)
                            <div><dt>Target URL</dt><dd class="order-target-url">{{ $order->destination_url }}</dd></div>
                        @endif
                    </dl>
                </article>
                @if ($order->paymentTransaction?->status === 'successful')
                    <article class="order-detail-card">
                        <p class="eyebrow">Payment &amp; payout</p>
                        <p>{{ $order->payment_status === 'paid' ? 'Payment secured in escrow.' : str($order->payment_status)->headline() }}</p>
                        <dl>
                            <div><dt>Buyer paid</dt><dd>{{ $order->currency }} {{ number_format($order->amount_cents / 100, 2) }}</dd></div>
                            <div><dt>Platform commission ({{ number_format($order->paymentTransaction->commission_percent, 2) }}%)</dt><dd>{{ $order->currency }} {{ number_format($order->platform_commission_cents / 100, 2) }}</dd></div>
                            <div><dt>Publisher amount</dt><dd>{{ $order->currency }} {{ number_format($order->publisher_amount_cents / 100, 2) }}</dd></div>
                            <div><dt>Payout status</dt><dd>{{ str($order->payout_status)->replace('_', ' ')->headline() }}</dd></div>
                        </dl>
                        <small>Transaction {{ $order->transaction_id }}</small>
                    </article>
                @endif
                @if (! $isPublisher && $order->status === 'pending' && $order->paymentTransaction?->gateway === 'razorpay' && $order->paymentTransaction->status === 'pending' && $order->razorpay_order_id)
                    <article class="order-detail-card">
                        <p class="eyebrow">Payment</p>
                        <p>Your payment is awaiting confirmation.</p>
                        <a class="btn btn-primary" href="{{ route('advertiser.checkout.razorpay', $order) }}">Continue Razorpay checkout</a>
                    </article>
                @endif
                @if (! $isPublisher && $order->paymentTransaction?->gateway === 'manual_upi' && $order->paymentTransaction->status === 'pending')
                    <article class="order-detail-card">
                        <p class="eyebrow">Manual UPI payment</p>
                        <p>Pay {{ $order->currency }} {{ number_format($order->amount_cents / 100, 2) }} to <strong>{{ $order->paymentTransaction->manual_upi_id }}</strong>. The order stays pending until an administrator verifies the bank credit.</p>
                        @if ($order->paymentTransaction->manual_upi_payee_name)<p>Payee: {{ $order->paymentTransaction->manual_upi_payee_name }}</p>@endif
                        @if ($manualPaymentSubmission?->status === 'pending')
                            <p>Proof submitted with UTR <strong>{{ $manualPaymentSubmission->utr }}</strong>; awaiting admin verification.</p>
                        @else
                            @if ($manualPaymentSubmission?->status === 'rejected')
                                <div class="alert alert-warning">Payment proof rejected: {{ $manualPaymentSubmission->rejection_reason }} Submit corrected proof after checking the UTR.</div>
                            @endif
                            <form method="POST" action="{{ route('advertiser.checkout.manual-upi.store', $order) }}" enctype="multipart/form-data" class="form-stack">
                                @csrf
                                <label class="form-label" for="order-manual-upi-utr">UTR / transaction ID</label>
                                <input class="form-control" id="order-manual-upi-utr" name="utr" maxlength="64" required>
                                <label class="form-label" for="order-manual-upi-screenshot">Payment screenshot</label>
                                <input class="form-control" id="order-manual-upi-screenshot" name="screenshot" type="file" accept="image/jpeg,image/png,image/webp" required>
                                <button class="btn btn-primary" type="submit">Submit payment proof</button>
                            </form>
                        @endif
                    </article>
                @endif
                @if ($order->paymentTransaction?->gateway === 'manual_upi' && $order->paymentTransaction->status === 'successful')
                    <article class="order-detail-card">
                        <p class="eyebrow">Work approval &amp; escrow</p>
                        <p>Work status: {{ str($order->work_status)->replace('_', ' ')->headline() }}</p>
                        @if ($order->dispute_status === 'open')
                            <div class="alert alert-warning">A dispute is open. Publisher funds remain held while admin reviews it.</div>
                        @elseif ($order->release_at && $order->work_status === 'buyer_approved')
                            <p>Funds release <time data-local-time datetime="{{ $order->release_at->toIso8601String() }}">{{ $order->release_at->format('M j, Y H:i') }} UTC</time>.</p>
                            @if ($isPublisher)<p data-release-countdown data-release-at="{{ $order->release_at->toIso8601String() }}"></p>@endif
                        @endif
                        @if ($isPublisher && in_array($order->work_status, ['pending', 'revision_requested'], true) && $order->dispute_status === 'none')
                            <form method="POST" action="{{ route('publisher.orders.work.submit', $order) }}">
                                @csrf
                                <button class="btn btn-primary" type="submit">Mark work submitted</button>
                            </form>
                        @elseif (! $isPublisher && $order->work_status === 'submitted' && $order->dispute_status === 'none')
                            <form method="POST" action="{{ route('advertiser.orders.work.approve', $order) }}" class="mb-2">
                                @csrf<button class="btn btn-primary" type="submit">Approve work</button>
                            </form>
                            <form method="POST" action="{{ route('advertiser.orders.work.revision', $order) }}" class="form-stack mb-2">
                                @csrf
                                <label class="form-label" for="work-revision-reason">Revision request</label>
                                <textarea class="form-control" id="work-revision-reason" name="reason" maxlength="2000" required></textarea>
                                <button class="btn btn-outline-primary" type="submit">Request revision</button>
                            </form>
                            <form method="POST" action="{{ route('advertiser.orders.dispute', $order) }}" class="form-stack">
                                @csrf
                                <label class="form-label" for="work-dispute-reason">Dispute reason</label>
                                <textarea class="form-control" id="work-dispute-reason" name="reason" maxlength="2000" required></textarea>
                                <button class="btn btn-outline-danger" type="submit">Raise a dispute</button>
                            </form>
                        @elseif (! $isPublisher && $order->work_status === 'buyer_approved' && $order->dispute_status === 'none')
                            <form method="POST" action="{{ route('advertiser.orders.dispute', $order) }}" class="form-stack">
                                @csrf
                                <label class="form-label" for="approved-work-dispute-reason">Dispute reason</label>
                                <textarea class="form-control" id="approved-work-dispute-reason" name="reason" maxlength="2000" required></textarea>
                                <button class="btn btn-outline-danger" type="submit">Raise a dispute during holding period</button>
                            </form>
                        @endif
                    </article>
                @endif
                <article class="order-detail-card order-contact-card">
                    <p class="eyebrow">{{ $isPublisher ? 'Buyer' : 'Publisher' }}</p>
                    <div class="chat-contact">
                        <span class="chat-avatar">{{ str($otherParty->name)->explode(' ')->take(2)->map(fn ($part) => str($part)->substr(0, 1))->implode('') }}</span>
                        <span><strong>{{ $otherParty->name }}</strong><small>Order participant</small></span>
                    </div>
                </article>
                @include('marketplace.partials.publisher-qr-code', [
                    'qrCode' => $order->publisher->customQrCode,
                    'publisherName' => $order->publisher->name,
                    'panelClass' => 'order-detail-card publisher-qr-code-panel',
                ])
                <article class="order-detail-card order-email-preference">
                    <p class="eyebrow">Notifications</p>
                    <p>In-app alerts are enabled. Email notifications are {{ $emailMessagesEnabled ? 'on' : 'off' }}.</p>
                    <a href="{{ route('profile.edit') }}">Manage email preferences</a>
                </article>
            </aside>
        </div>

        @if ($order->article && (! $isPublisher || $order->status === 'paid'))
            <section class="order-article-panel" aria-labelledby="order-article-heading">
                <div class="order-article-heading">
                    <div>
                        <p class="eyebrow">Guest post</p>
                        <h2 id="order-article-heading">Article submission</h2>
                    </div>
                    <span class="order-status-pill">{{ str($order->article->status)->replace('_', ' ')->headline() }}</span>
                </div>
                @if ($order->article_option === 'writing_required')
                    <p>The buyer selected the publisher article-writing service. Coordinate the writing brief and delivery in this order conversation.</p>
                @else
                    <h3>{{ $order->article->article_title }}</h3>
                    @if ($order->article->article_content)
                        <div class="order-article-content">{!! $order->article->article_content !!}</div>
                    @endif
                    @if ($order->article->article_file_path)
                        <p>
                            <a href="{{ route('orders.article.document', $order) }}{{ $order->article->article_file_mime === 'application/pdf' ? '?inline=1' : '' }}" target="_blank" rel="noopener noreferrer">Preview submitted article</a>
                            · <a href="{{ route('orders.article.document', $order) }}">Download {{ $order->article->article_file_name }}</a>
                        </p>
                    @endif
                    @if ($order->article->featured_image_path)
                        <figure class="order-article-image">
                            <img src="{{ route('orders.article.image', $order) }}" alt="Submitted article featured image">
                            <figcaption>Featured image</figcaption>
                        </figure>
                    @endif
                    <dl class="order-article-details">
                        @if ($order->article->target_url)<div><dt>Target URL</dt><dd><a href="{{ $order->article->target_url }}" rel="nofollow noopener noreferrer">{{ $order->article->target_url }}</a></dd></div>@endif
                        @if ($order->article->anchor_text)<div><dt>Anchor text</dt><dd>{{ $order->article->anchor_text }}</dd></div>@endif
                        @if ($order->article->special_instructions)<div><dt>Special instructions</dt><dd>{{ $order->article->special_instructions }}</dd></div>@endif
                    </dl>
                @endif

                @if ($order->article->publisher_feedback)
                    <div class="alert alert-warning"><strong>Publisher feedback:</strong> {{ $order->article->publisher_feedback }}</div>
                @endif

                @if (! $isPublisher && $order->article->status === 'revision_requested')
                    <form method="POST" action="{{ route('advertiser.orders.article.resubmit', $order) }}" enctype="multipart/form-data" class="order-article-revision form-stack">
                        @csrf
                        <h3>Revise and resubmit</h3>
                        <label for="revision-title">Article Title</label>
                        <input id="revision-title" class="form-control" type="text" name="article_title" value="{{ old('article_title', $order->article->article_title) }}" maxlength="255" required>
                        <label for="revision-editor">Article Content</label>
                        <div class="article-editor-toolbar" role="toolbar" aria-label="Article formatting">
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-editor-command="bold"><strong>B</strong></button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-editor-command="italic"><em>I</em></button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-editor-command="insertUnorderedList">Bulleted list</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" data-editor-command="insertOrderedList">Numbered list</button>
                        </div>
                        <div id="revision-editor" class="form-control article-content-editor" contenteditable="true" role="textbox" aria-multiline="true" data-article-editor>{!! old('article_content', $order->article->article_content) !!}</div>
                        <textarea name="article_content" hidden data-article-content></textarea>
                        <label for="revision-document">Upload a replacement article (DOC, DOCX, PDF)</label>
                        <input id="revision-document" class="form-control" type="file" name="article_document" accept=".doc,.docx,.pdf">
                        <label for="revision-image">Featured Image</label>
                        <input id="revision-image" class="form-control" type="file" name="featured_image" accept=".jpg,.jpeg,.png,.webp">
                        <label for="revision-target-url">Target URL</label>
                        <input id="revision-target-url" class="form-control" type="url" name="target_url" value="{{ old('target_url', $order->article->target_url) }}" maxlength="2048">
                        <label for="revision-anchor-text">Anchor Text</label>
                        <input id="revision-anchor-text" class="form-control" type="text" name="anchor_text" value="{{ old('anchor_text', $order->article->anchor_text) }}" maxlength="255">
                        <label for="revision-instructions">Special Instructions</label>
                        <textarea id="revision-instructions" class="form-control" name="special_instructions" rows="3" maxlength="5000">{{ old('special_instructions', $order->article->special_instructions) }}</textarea>
                        <button class="btn btn-primary" type="submit">Resubmit article</button>
                    </form>
                @endif

                @if ($isPublisher && $order->status === 'paid')
                    <div class="order-article-actions">
                        @if ($order->article->status === 'pending_article')
                            <form method="POST" action="{{ route('publisher.orders.article.review', [$order, $order->article]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="action" value="under_review">
                                <button class="btn btn-outline-primary" type="submit">Start review</button>
                            </form>
                        @elseif ($order->article->status === 'under_review')
                            <form method="POST" action="{{ route('publisher.orders.article.review', [$order, $order->article]) }}" class="order-article-revision">
                                @csrf @method('PATCH')
                                <input type="hidden" name="action" value="revision_requested">
                                <label for="revision-reason">Request revision / reject with reason</label>
                                <textarea id="revision-reason" class="form-control" name="reason" rows="3" maxlength="2000" required></textarea>
                                <button class="btn btn-outline-danger mt-2" type="submit">Request revision</button>
                            </form>
                            <form method="POST" action="{{ route('publisher.orders.article.review', [$order, $order->article]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="action" value="approved">
                                <button class="btn btn-primary" type="submit">Approve article</button>
                            </form>
                        @elseif ($order->article->status === 'approved')
                            <form method="POST" action="{{ route('publisher.orders.article.review', [$order, $order->article]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="action" value="publishing">
                                <button class="btn btn-primary" type="submit">Mark as publishing</button>
                            </form>
                        @elseif ($order->article->status === 'publishing')
                            <form method="POST" action="{{ route('publisher.orders.article.review', [$order, $order->article]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="action" value="published">
                                <button class="btn btn-primary" type="submit">Mark as published</button>
                            </form>
                        @endif
                    </div>
                @endif
            </section>
        @endif
    </section>

    <script>
        (() => {
            const countdown = document.querySelector('[data-release-countdown]');
            if (countdown) {
                const updateCountdown = () => {
                    const milliseconds = new Date(countdown.dataset.releaseAt).getTime() - Date.now();
                    if (milliseconds <= 0) {
                        countdown.textContent = 'Release is due and will be processed automatically.';
                        return;
                    }
                    const hours = Math.floor(milliseconds / 3600000);
                    const minutes = Math.floor((milliseconds % 3600000) / 60000);
                    const seconds = Math.floor((milliseconds % 60000) / 1000);
                    countdown.textContent = `Release countdown: ${hours}h ${minutes}m ${seconds}s`;
                };
                updateCountdown();
                window.setInterval(updateCountdown, 1000);
            }
            document.querySelectorAll('[data-article-editor]').forEach((editor) => {
                const form = editor.closest('form');
                const content = form.querySelector('[data-article-content]');
                form.querySelectorAll('[data-editor-command]').forEach((button) => {
                    button.addEventListener('click', () => {
                        editor.focus();
                        document.execCommand(button.dataset.editorCommand, false);
                    });
                });
                form.addEventListener('submit', () => {
                    content.value = editor.innerHTML;
                });
            });
            const container = document.querySelector('[data-chat-messages]');
            const loading = document.querySelector('[data-chat-loading]');
            const olderButton = document.querySelector('[data-load-older]');
            const errorBox = document.querySelector('[data-chat-error]');
            const form = document.querySelector('[data-chat-form]');
            const messagesUrl = @json(route('orders.messages.list', $order));
            const sendUrl = @json(route('orders.messages.store', $order));
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const rendered = new Map();
            let firstMessageId = null;
            let initialized = false;
            let busy = false;

            const renderMessage = (message) => {
                let row = rendered.get(message.id);
                if (!row) {
                    row = document.createElement('article');
                    row.className = `chat-message ${message.is_buyer ? 'chat-message-buyer' : 'chat-message-publisher'}`;
                    row.dataset.messageId = message.id;

                    const avatar = document.createElement('span');
                    avatar.className = 'chat-avatar chat-message-avatar';
                    avatar.textContent = message.sender_initials;
                    row.append(avatar);

                    const content = document.createElement('div');
                    content.className = 'chat-message-content';
                    const meta = document.createElement('div');
                    meta.className = 'chat-message-meta';
                    const name = document.createElement('strong');
                    name.textContent = message.sender_name;
                    const time = document.createElement('time');
                    time.dateTime = message.sent_at;
                    time.textContent = message.sent_label;
                    meta.append(name, time);

                    const bubble = document.createElement('div');
                    bubble.className = 'chat-bubble';
                    const body = document.createElement('p');
                    body.className = 'chat-message-body';
                    bubble.append(body);

                    const attachment = document.createElement('div');
                    attachment.className = 'chat-message-attachment';
                    bubble.append(attachment);

                    const receipt = document.createElement('small');
                    receipt.className = 'chat-read-receipt';
                    content.append(meta, bubble, receipt);
                    row.append(content);
                    rendered.set(message.id, row);
                }

                const body = row.querySelector('.chat-message-body');
                body.textContent = message.body || '';
                body.hidden = !message.body;
                const attachmentBox = row.querySelector('.chat-message-attachment');
                attachmentBox.replaceChildren();
                if (message.attachment_url) {
                    if (message.attachment_mime?.startsWith('image/')) {
                        const image = document.createElement('img');
                        image.src = `${message.attachment_url}?inline=1`;
                        image.alt = message.attachment_name;
                        image.loading = 'lazy';
                        attachmentBox.append(image);
                    }
                    const link = document.createElement('a');
                    link.href = message.attachment_url;
                    link.textContent = `Download ${message.attachment_name}`;
                    link.setAttribute('download', '');
                    attachmentBox.append(link);
                }
                const receipt = row.querySelector('.chat-read-receipt');
                receipt.textContent = message.is_mine ? (message.read_at ? 'Seen' : 'Sent') : '';
                return row;
            };

            const fetchMessages = async (before = null) => {
                const url = new URL(messagesUrl, window.location.origin);
                if (before) url.searchParams.set('before', before);
                const response = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('Unable to refresh this conversation.');
                return response.json();
            };

            const updateMessages = async () => {
                if (busy) return;
                busy = true;
                try {
                    const data = await fetchMessages();
                    loading?.remove();
                    const wasNearBottom = container.scrollHeight - container.scrollTop - container.clientHeight < 100;
                    let added = false;
                    for (const message of data.messages) {
                        const exists = rendered.has(message.id);
                        const row = renderMessage(message);
                        if (!exists) {
                            container.append(row);
                            added = true;
                        }
                    }
                    firstMessageId = data.messages[0]?.id ?? firstMessageId;
                    olderButton.hidden = !data.has_more;
                    const sendButton = form?.querySelector('[data-chat-send]');
                    if (sendButton) sendButton.disabled = !data.can_send;
                    if (!initialized || (added && wasNearBottom)) container.scrollTop = container.scrollHeight;
                    initialized = true;
                    errorBox.hidden = true;
                } catch (error) {
                    errorBox.textContent = error.message;
                    errorBox.hidden = false;
                } finally {
                    busy = false;
                }
            };

            olderButton.addEventListener('click', async () => {
                if (!firstMessageId || busy) return;
                busy = true;
                olderButton.disabled = true;
                try {
                    const data = await fetchMessages(firstMessageId);
                    const previousHeight = container.scrollHeight;
                    const olderRows = [];
                    for (const message of data.messages) {
                        if (rendered.has(message.id)) continue;
                        olderRows.push(renderMessage(message));
                    }
                    for (const row of olderRows) container.insertBefore(row, container.firstChild);
                    firstMessageId = data.messages[0]?.id ?? firstMessageId;
                    olderButton.hidden = !data.has_more;
                    container.scrollTop += container.scrollHeight - previousHeight;
                } catch (error) {
                    errorBox.textContent = error.message;
                    errorBox.hidden = false;
                } finally {
                    olderButton.disabled = false;
                    busy = false;
                }
            });

            document.querySelector('[data-chat-attachment]')?.addEventListener('change', (event) => {
                document.querySelector('[data-attachment-name]').textContent = event.target.files[0]?.name ?? '';
            });

            form?.addEventListener('submit', async (event) => {
                event.preventDefault();
                if (busy) return;
                busy = true;
                const button = form.querySelector('[data-chat-send]');
                button.disabled = true;
                errorBox.hidden = true;
                try {
                    const response = await fetch(sendUrl, {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: new FormData(form),
                    });
                    const data = await response.json();
                    if (!response.ok) {
                        const validationMessage = data.errors ? Object.values(data.errors).flat()[0] : data.message;
                        throw new Error(validationMessage || 'Message could not be sent.');
                    }
                    form.reset();
                    document.querySelector('[data-attachment-name]').textContent = '';
                    const row = renderMessage(data.message);
                    container.append(row);
                    firstMessageId ??= data.message.id;
                    container.scrollTop = container.scrollHeight;
                } catch (error) {
                    errorBox.textContent = error.message;
                    errorBox.hidden = false;
                } finally {
                    button.disabled = false;
                    busy = false;
                }
            });

            updateMessages();
            window.setInterval(updateMessages, 4000);
        })();
    </script>
@endsection
