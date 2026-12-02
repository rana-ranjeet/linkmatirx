<?php

namespace App\Http\Controllers\Publisher;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CustomQrCodeController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'qr_code' => ['required', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        $publisher = $request->user();
        $qrCode = $publisher->customQrCode()->first();
        $oldPath = $qrCode?->image_path;
        $newPath = $validated['qr_code']->store('publisher-qr-codes', 'local');
        abort_unless(is_string($newPath), 500, 'The QR code could not be stored. Please try again.');

        $publisher->customQrCode()->updateOrCreate(
            ['publisher_id' => $publisher->id],
            [
                'image_path' => $newPath,
                'status' => 'pending',
                'is_active' => true,
                'moderation_note' => null,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ],
        );

        if ($oldPath && $oldPath !== $newPath) {
            $disk = Storage::disk('local');
            if ($disk->exists($oldPath)) {
                $disk->delete($oldPath);
            }
        }

        return redirect()->route('publisher.dashboard')
            ->with('status', 'Your QR code was uploaded and is awaiting admin approval.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $qrCode = $request->user()->customQrCode()->first();

        if ($qrCode) {
            $path = $qrCode->image_path;
            $qrCode->delete();
            abort_unless(Storage::disk('local')->delete($path), 500, 'The QR code file could not be removed.');
        }

        return redirect()->route('publisher.dashboard')
            ->with('status', 'Your custom QR code was removed.');
    }

    public function image(Request $request)
    {
        $qrCode = $request->user()->customQrCode()->first();
        abort_unless($qrCode, 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($qrCode->image_path), 404);

        return $disk->response(
            $qrCode->image_path,
            'custom-qr-code.'.$this->extension($qrCode->image_path),
            [
                'X-Content-Type-Options' => 'nosniff',
                'Cache-Control' => 'no-store, private',
            ],
            'inline',
        );
    }

    private function extension(string $path): string
    {
        return pathinfo($path, PATHINFO_EXTENSION);
    }
}
