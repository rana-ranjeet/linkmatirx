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
        $qrCode = $publisher->customQrCode;
        $oldPath = $qrCode?->image_path;
        $newPath = $validated['qr_code']->store('publisher-qr-codes', 'local');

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

        if ($oldPath) {
            Storage::disk('local')->delete($oldPath);
        }

        return redirect()->route('publisher.dashboard')
            ->with('status', 'Your QR code was uploaded and is awaiting admin approval.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $qrCode = $request->user()->customQrCode;

        if ($qrCode) {
            $path = $qrCode->image_path;
            $qrCode->delete();
            Storage::disk('local')->delete($path);
        }

        return redirect()->route('publisher.dashboard')
            ->with('status', 'Your custom QR code was removed.');
    }

    public function image(Request $request)
    {
        $qrCode = $request->user()->customQrCode;
        abort_unless($qrCode, 404);

        return Storage::disk('local')->response(
            $qrCode->image_path,
            'custom-qr-code.'.$this->extension($qrCode->image_path),
            ['X-Content-Type-Options' => 'nosniff'],
            'inline',
        );
    }

    private function extension(string $path): string
    {
        return pathinfo($path, PATHINFO_EXTENSION);
    }
}
