<?php

namespace App\Http\Controllers\Advertiser;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ManualUpiPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ManualUpiPaymentController extends Controller
{
    public function store(Request $request, Order $order, ManualUpiPaymentService $payments): RedirectResponse
    {
        abort_unless($order->advertiser_id === $request->user()->id, 404);
        $validated = $request->validate([
            'utr' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{6,64}$/'],
            'screenshot' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);
        $file = $request->file('screenshot');
        $path = $file->storeAs(
            'manual-upi-payments/'.$order->id,
            Str::uuid().'.'.strtolower($file->extension()),
            'local',
        );
        abort_if($path === false, 500, 'The payment screenshot could not be stored.');

        try {
            $payments->submit($order, $request->user(), $validated['utr'], $path);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        return redirect()->route('advertiser.orders.show', $order)
            ->with('status', 'Payment proof submitted. The order will activate only after an administrator verifies the bank credit.');
    }
}
