@extends('layouts.site')

@section('title', 'SEO provider settings')

@section('content')
    <section class="page-hero">
        <div class="container">
            <a class="back-link" href="{{ route('admin.dashboard') }}">&larr; Admin dashboard</a>
            <p class="eyebrow mt-3">SEO integrations</p>
            <h1>SEO provider settings</h1>
            <p>Configure server-side Moz and Ahrefs credentials for automated publisher metrics.</p>
        </div>
    </section>
    <section class="section-space">
        <div class="container form-page">
            <form method="POST" action="{{ route('admin.seo.settings.update') }}" class="form-panel form-stack">
                @csrf
                @method('PUT')
                <div class="alert alert-info">Credentials saved here are encrypted in the database. Leave a field blank to keep its saved value. Environment credentials remain supported as a fallback and are never sent to the browser.</div>
                @foreach (['ahrefs' => 'Ahrefs', 'moz' => 'Moz'] as $provider => $label)
                    @php($status = $settings->{$provider.'_status'} ?? 'not_configured')
                    <section class="listing-section" aria-labelledby="{{ $provider }}-settings-heading">
                        <div class="listing-section-heading"><span>{{ $loop->iteration }}</span><div><h2 id="{{ $provider }}-settings-heading">{{ $label }}</h2><p>Connection: <strong>{{ $configured[$provider] ? 'Configured' : 'Not configured' }}</strong> · Last successful request: <strong>{{ $settings->{$provider.'_last_success_at'}?->format('Y-m-d H:i T') ?? 'Never' }}</strong></p></div></div>
                        @if ($provider === 'ahrefs')
                            <div><label class="form-label" for="ahrefs-api-key">Ahrefs API key</label><input id="ahrefs-api-key" class="form-control" type="password" name="ahrefs_api_key" autocomplete="new-password" placeholder="{{ $configured['ahrefs'] ? 'Saved or configured in environment' : 'Enter API key' }}">@error('ahrefs_api_key')<p class="field-error">{{ $message }}</p>@enderror</div>
                        @else
                            <div><label class="form-label" for="moz-api-token">Moz API token</label><input id="moz-api-token" class="form-control" type="password" name="moz_api_token" autocomplete="new-password" placeholder="{{ $configured['moz'] ? 'Saved or configured in environment' : 'Enter API token' }}">@error('moz_api_token')<p class="field-error">{{ $message }}</p>@enderror</div>
                            <p class="form-hint">Legacy Moz credentials remain available if required.</p>
                            <div class="form-row">
                                <div><label class="form-label" for="moz-access-id">Moz Access ID</label><input id="moz-access-id" class="form-control" type="password" name="moz_access_id" autocomplete="new-password">@error('moz_access_id')<p class="field-error">{{ $message }}</p>@enderror</div>
                                <div><label class="form-label" for="moz-secret-key">Moz Secret Key</label><input id="moz-secret-key" class="form-control" type="password" name="moz_secret_key" autocomplete="new-password">@error('moz_secret_key')<p class="field-error">{{ $message }}</p>@enderror</div>
                            </div>
                        @endif
                        <p>Last connection check: {{ $settings->{$provider.'_last_checked_at'}?->format('Y-m-d H:i T') ?? 'Never' }} · Status: {{ str($status)->replace('_', ' ')->headline() }}</p>
                        @if ($settings->{$provider.'_last_error'})
                            <p class="field-error">{{ $settings->{$provider.'_last_error'} }}</p>
                        @endif
                        <button class="btn btn-outline-primary" type="button" data-test-provider="{{ $provider }}" data-test-url="{{ route('admin.seo.settings.test', $provider) }}">Test {{ $label }} connection</button>
                        <p class="form-hint" data-test-result="{{ $provider }}" role="status" aria-live="polite"></p>
                    </section>
                @endforeach
                <button class="btn btn-primary align-self-start" type="submit">Save SEO credentials</button>
            </form>
        </div>
    </section>
@endsection

@push('scripts')
    <script>
        document.querySelectorAll('[data-test-provider]').forEach((button) => {
            button.addEventListener('click', async () => {
                const result = document.querySelector(`[data-test-result="${button.dataset.testProvider}"]`);
                button.disabled = true;
                result.textContent = 'Testing provider connection…';
                try {
                    const response = await fetch(button.dataset.testUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content ?? '',
                        },
                    });
                    const payload = await response.json();
                    result.textContent = payload.message ?? 'Connection test failed.';
                } catch {
                    result.textContent = 'Connection test could not be completed.';
                } finally {
                    button.disabled = false;
                }
            });
        });
    </script>
@endpush
