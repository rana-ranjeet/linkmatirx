<?php

namespace App\Http\Controllers;

use App\Models\PublisherQrCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PublisherQrCodeImageController extends Controller
{
    public function show(Request $request, PublisherQrCode $publisherQrCode)
    {
        abort_unless(
            $publisherQrCode->status === 'approved' && $publisherQrCode->is_active,
            404,
        );
        $disk = Storage::disk('local');
        abort_unless($disk->exists($publisherQrCode->image_path), 404);

        $filename = Str::slug($publisherQrCode->publisher->name).'-qr-code.'.pathinfo($publisherQrCode->image_path, PATHINFO_EXTENSION);

        return $disk->response(
            $publisherQrCode->image_path,
            $filename,
            ['X-Content-Type-Options' => 'nosniff'],
            $request->boolean('download') ? 'attachment' : 'inline',
        );
    }
}
