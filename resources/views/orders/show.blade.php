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
                        <div><dt>Placed</dt><dd>{{ $order->created_at->format('M j, Y') }}</dd></div>
                        @if ($order->destination_url)
                            <div><dt>Target URL</dt><dd class="order-target-url">{{ $order->destination_url }}</dd></div>
                        @endif
                    </dl>
                </article>
                <article class="order-detail-card order-contact-card">
                    <p class="eyebrow">{{ $isPublisher ? 'Buyer' : 'Publisher' }}</p>
                    <div class="chat-contact">
                        <span class="chat-avatar">{{ str($otherParty->name)->explode(' ')->take(2)->map(fn ($part) => str($part)->substr(0, 1))->implode('') }}</span>
                        <span><strong>{{ $otherParty->name }}</strong><small>Order participant</small></span>
                    </div>
                </article>
                <article class="order-detail-card order-email-preference">
                    <p class="eyebrow">Notifications</p>
                    <p>In-app alerts are enabled. Email notifications are {{ $emailMessagesEnabled ? 'on' : 'off' }}.</p>
                    <a href="{{ route('profile.edit') }}">Manage email preferences</a>
                </article>
            </aside>
        </div>
    </section>

    <script>
        (() => {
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
