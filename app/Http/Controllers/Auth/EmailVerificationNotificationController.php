<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()) {
            if ($request->user()->hasVerifiedEmail()) {
                return redirect()->route('dashboard');
            }

            $request->user()->sendEmailVerificationNotification();

            return back()->with('status', 'A fresh verification link has been sent to your email address.');
        }

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        $user = User::query()->where('email', $validated['email'])->first();

        if ($user && ! $user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }

        return back()->with(
            'status',
            'If that email address belongs to an unverified account, a new verification link has been sent.'
        );
    }
}
