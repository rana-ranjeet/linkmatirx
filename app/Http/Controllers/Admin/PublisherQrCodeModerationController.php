<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PublisherQrCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PublisherQrCodeModerationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:pending,approved,rejected'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $qrCodes = PublisherQrCode::with(['publisher', 'reviewer'])
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($filters['q'] ?? null, function ($query, string $term) {
                $query->whereHas('publisher', fn ($publisher) => $publisher->where('name', 'like', '%'.$term.'%'));
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.publisher-qr-codes.index', compact('qrCodes', 'filters'));
    }

    public function image(PublisherQrCode $publisherQrCode)
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($publisherQrCode->image_path), 404);

        return $disk->response(
            $publisherQrCode->image_path,
            'publisher-'.$publisherQrCode->publisher_id.'-qr-code.'.pathinfo($publisherQrCode->image_path, PATHINFO_EXTENSION),
            ['X-Content-Type-Options' => 'nosniff'],
            'inline',
        );
    }

    public function update(Request $request, PublisherQrCode $publisherQrCode): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject,disable,enable'],
            'moderation_note' => ['required_if:action,reject', 'nullable', 'string', 'max:1000'],
        ]);

        if ($validated['action'] === 'enable') {
            abort_unless($publisherQrCode->status === 'approved', 409, 'Only approved QR codes can be enabled.');
        }

        $changes = match ($validated['action']) {
            'approve' => ['status' => 'approved', 'is_active' => true, 'moderation_note' => null],
            'reject' => ['status' => 'rejected', 'is_active' => false, 'moderation_note' => $validated['moderation_note']],
            'disable' => ['is_active' => false],
            'enable' => ['is_active' => true],
        };

        $publisherQrCode->update([
            ...$changes,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);

        return redirect()->route('admin.publisher-qr-codes.index')
            ->with('status', 'Publisher QR code moderation saved.');
    }
}
