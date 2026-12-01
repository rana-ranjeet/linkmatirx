<article class="{{ $panelClass }}">
    <p class="eyebrow">Publisher QR Code</p>
    <p><strong>{{ $publisherName }}</strong></p>
    @if ($qrCode && $qrCode->status === 'approved' && $qrCode->is_active)
        <img
            src="{{ route('publisher-qr-codes.image', $qrCode) }}"
            alt="{{ $publisherName }}’s QR code"
            width="180"
            height="180"
            style="display: block; max-width: 100%; height: auto; margin: .75rem 0; object-fit: contain;"
        >
        <a class="btn btn-outline-primary btn-sm" href="{{ route('publisher-qr-codes.image', ['publisherQrCode' => $qrCode, 'download' => 1]) }}">Download QR Code</a>
    @else
        <p>QR code not available.</p>
    @endif
</article>
