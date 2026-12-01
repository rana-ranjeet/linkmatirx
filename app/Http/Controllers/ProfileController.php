<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Http\Requests\ProfileUpdateRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $user->loadMissing('publisherProfile');

        return view('profile.edit', [
            'user' => $user,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $user = $request->user();
        $user->fill($validated);

        if ($user->isDirty('email')) {
            $user->email_verified_at = null;
        }

        $user->save();

        if ($user->role === UserRole::Publisher) {
            $profileFields = [
                'business_name',
                'business_type',
                'country_code',
                'phone',
                'currency',
                'number_of_sites',
                'do_follow_links',
                'owns_sites',
                'already_selling_articles',
            ];
            $profileDetails = array_intersect_key($validated, array_flip($profileFields));
            $profile = $user->publisherProfile()->firstOrNew([]);

            if (array_key_exists('country_code', $profileDetails)) {
                $profileDetails['country_code'] = strtoupper($profileDetails['country_code']);
            }

            if (isset($validated['payout_account_number'])) {
                $profileDetails += [
                    'payout_account_holder_name' => $validated['payout_account_holder_name'],
                    'payout_bank_name' => $validated['payout_bank_name'],
                    'payout_account_number' => $validated['payout_account_number'],
                    'payout_ifsc_code' => strtoupper($validated['payout_ifsc_code']),
                    'payout_account_type' => $validated['payout_account_type'],
                ];
            } else {
                foreach (['payout_account_holder_name', 'payout_bank_name', 'payout_ifsc_code', 'payout_account_type'] as $field) {
                    if (array_key_exists($field, $validated)) {
                        $profileDetails[$field] = $field === 'payout_ifsc_code'
                            ? strtoupper($validated[$field] ?? '')
                            : $validated[$field];
                    }
                }
            }

            if (filled($validated['razorpay_linked_account_id'] ?? null)) {
                $profileDetails['razorpay_linked_account_id'] = $validated['razorpay_linked_account_id'];
            }
            if (array_key_exists('payout_upi_id', $validated)) {
                $profileDetails['payout_upi_id'] = $validated['payout_upi_id'] ?: null;
            }

            $payoutFields = [
                'payout_account_holder_name',
                'payout_bank_name',
                'payout_account_number',
                'payout_ifsc_code',
                'payout_account_type',
                'razorpay_linked_account_id',
                'payout_upi_id',
            ];
            $payoutDetailsChanged = collect($payoutFields)->contains(
                fn (string $field): bool => array_key_exists($field, $profileDetails)
                    && ($profile->{$field} ?? null) !== $profileDetails[$field],
            );
            $profile->fill($profileDetails);
            if ($payoutDetailsChanged) {
                $profile->payout_account_verified_at = null;
            }
            $profile->save();
            $user->setRelation('publisherProfile', $profile);
        }

        return Redirect::route('profile.edit')->with('status', 'Your profile details were saved successfully.');
    }

    public function switchRole(Request $request): RedirectResponse
    {
        $user = $request->user();
        $targetRole = match ($user->role) {
            UserRole::Publisher => UserRole::Advertiser,
            UserRole::Advertiser => UserRole::Publisher,
            default => abort(403),
        };

        DB::transaction(function () use ($user, $targetRole): void {
            if ($targetRole === UserRole::Publisher) {
                $profile = $user->advertiserProfile;
                $user->publisherProfile()->firstOrCreate([], [
                    'business_name' => $profile?->company_name,
                    'business_type' => $profile?->business_type,
                    'country_code' => $profile?->country_code,
                    'phone' => $profile?->phone,
                    'currency' => $profile?->currency,
                ]);
            } else {
                $profile = $user->publisherProfile;
                $user->advertiserProfile()->firstOrCreate([], [
                    'company_name' => $profile?->business_name,
                    'business_type' => $profile?->business_type,
                    'country_code' => $profile?->country_code,
                    'phone' => $profile?->phone,
                    'currency' => $profile?->currency,
                ]);
            }

            $user->role = $targetRole;
            $user->save();
        });

        $route = $targetRole === UserRole::Publisher ? 'publisher.dashboard' : 'advertiser.dashboard';

        return Redirect::route($route)->with('status', 'Account switched to '.($targetRole === UserRole::Publisher ? 'publisher' : 'buyer').' mode.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
