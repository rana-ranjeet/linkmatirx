@extends('layouts.site')

@section('title', 'Publisher QR code reviews')

@section('content')
    <section class="page-hero">
        <div class="container">
            <p class="eyebrow">Administration</p>
            <h1>Publisher QR codes</h1>
            <p>Review publisher-uploaded QR codes before they are shown to buyers.</p>
        </div>
    </section>
    <section class="section-space">
        <div class="container">
            <form method="GET" action="{{ route('admin.publisher-qr-codes.index') }}" class="admin-filters">
                <div>
                    <label class="form-label" for="qr-publisher-search">Search publisher</label>
                    <input class="form-control" id="qr-publisher-search" name="q" value="{{ $filters['q'] ?? '' }}">
                </div>
                <div>
                    <label class="form-label" for="qr-status-filter">Review status</label>
                    <select class="form-select" id="qr-status-filter" name="status">
                        <option value="">All statuses</option>
                        @foreach (['pending', 'approved', 'rejected'] as $status)
                            <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ ucfirst($status) }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-primary" type="submit">Filter</button>
                <a class="btn btn-outline-secondary" href="{{ route('admin.publisher-qr-codes.index') }}">Clear</a>
            </form>

            @forelse ($qrCodes as $qrCode)
                <article class="admin-website-card">
                    <div class="admin-website-head">
                        <div>
                            <span class="status-badge status-{{ $qrCode->status }}">QR: {{ ucfirst($qrCode->status) }}</span>
                            <span class="status-badge">{{ $qrCode->is_active ? 'Active' : 'Disabled' }}</span>
                            <h2>{{ $qrCode->publisher->name }}</h2>
                            <p>{{ $qrCode->publisher->email }} · Uploaded {{ $qrCode->created_at->format('M j, Y') }}</p>
                        </div>
                        <img src="{{ route('admin.publisher-qr-codes.image', $qrCode) }}" alt="QR code uploaded by {{ $qrCode->publisher->name }}" width="160" height="160" style="max-width: 100%; height: auto; object-fit: contain;">
                    </div>
                    @if ($qrCode->moderation_note)
                        <p class="review-note"><strong>Moderation note:</strong> {{ $qrCode->moderation_note }}</p>
                    @endif
                    @if ($qrCode->reviewer)
                        <p class="text-muted">Last reviewed by {{ $qrCode->reviewer->name }} on {{ $qrCode->reviewed_at?->format('M j, Y H:i') }}</p>
                    @endif
                    <div class="review-actions">
                        <form method="POST" action="{{ route('admin.publisher-qr-codes.update', $qrCode) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="action" value="approve">
                            <button class="btn btn-success" type="submit">Approve and enable</button>
                        </form>
                        <form method="POST" action="{{ route('admin.publisher-qr-codes.update', $qrCode) }}" class="reject-form">
                            @csrf @method('PATCH')
                            <input type="hidden" name="action" value="reject">
                            <label class="visually-hidden" for="qr-reason-{{ $qrCode->id }}">Rejection reason</label>
                            <input class="form-control" id="qr-reason-{{ $qrCode->id }}" name="moderation_note" maxlength="1000" placeholder="Reason for rejection" required>
                            <button class="btn btn-outline-danger" type="submit">Reject</button>
                        </form>
                        @if ($qrCode->is_active)
                            <form method="POST" action="{{ route('admin.publisher-qr-codes.update', $qrCode) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="action" value="disable">
                                <button class="btn btn-outline-secondary" type="submit">Disable</button>
                            </form>
                        @elseif ($qrCode->status === 'approved')
                            <form method="POST" action="{{ route('admin.publisher-qr-codes.update', $qrCode) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="action" value="enable">
                                <button class="btn btn-outline-primary" type="submit">Enable</button>
                            </form>
                        @endif
                    </div>
                </article>
            @empty
                <div class="empty-state">
                    <h2>No publisher QR codes found</h2>
                    <p>Uploaded publisher QR codes will appear here for review.</p>
                </div>
            @endforelse
            {{ $qrCodes->links() }}
        </div>
    </section>
@endsection
