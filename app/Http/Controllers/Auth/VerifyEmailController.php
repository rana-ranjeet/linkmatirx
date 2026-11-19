<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Events\Verified;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class VerifyEmailController extends Controller
{
    /**
     * Verify the email address from a signed link and authenticate its owner.
     */
    public function __invoke(Request $request, string $id, string $hash): RedirectResponse|Response|View
    {
        if (! $request->hasValidSignature()) {
            return $this->invalidLink();
        }

        $user = User::query()->find($id);

        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return $this->invalidLink();
        }

        if ($user->is_suspended) {
            return redirect()->route('login')->withErrors([
                'email' => 'Your account is suspended. Contact support for assistance.',
            ]);
        }

        if (! $user->hasVerifiedEmail() && $user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    private function invalidLink(): Response
    {
        return response()->view('auth.verify-email-invalid', [], 403);
    }
}
