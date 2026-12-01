@extends('layouts.site')

@section('title', 'Profile settings')

@section('content')
    <section class="page-hero">
        <div class="container"><p class="eyebrow">Account settings</p><h1>Your profile</h1><p>Update your account details and security settings.</p></div>
    </section>
    <section class="section-space">
        <div class="container profile-wrap">
            @if (session('status'))
                <div class="alert alert-success" role="status">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    <p class="mb-1">Your changes could not be saved. Review the following fields:</p>
                    <ul class="mb-0">@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
                </div>
            @endif
            <section class="profile-section">
                <h2>Profile information</h2>
                <p>Update the name and email address associated with your account.</p>
                <form method="POST" action="{{ route('profile.update') }}" class="form-stack">
                    @csrf
                    @method('PATCH')
                    <div><label class="form-label" for="name">Name</label><input class="form-control" id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required autocomplete="name">@error('name')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label class="form-label" for="email">Email address</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required autocomplete="username">@error('email')<p class="field-error">{{ $message }}</p>@enderror</div>
                    @if ($user->role === \App\Enums\UserRole::Publisher)
                        @php($publisherProfile = $user->publisherProfile)
                        <h3 class="profile-subheading">Publisher details</h3>
                        <div><label class="form-label" for="business_name">Business name</label><input class="form-control" id="business_name" name="business_name" maxlength="255" value="{{ old('business_name', $publisherProfile?->business_name) }}">@error('business_name')<p class="field-error">{{ $message }}</p>@enderror</div>
                        <div class="form-row">
                            <div><label class="form-label" for="business_type">Business type</label><select class="form-select" id="business_type" name="business_type"><option value="">Select business type</option>@foreach (['brand', 'agency', 'publisher', 'ecommerce', 'other'] as $type)<option value="{{ $type }}" @selected(old('business_type', $publisherProfile?->business_type) === $type)>{{ str($type)->headline() }}</option>@endforeach</select>@error('business_type')<p class="field-error">{{ $message }}</p>@enderror</div>
                            <div><label class="form-label" for="country_code">Country code</label><input class="form-control" id="country_code" name="country_code" maxlength="2" value="{{ old('country_code', $publisherProfile?->country_code) }}">@error('country_code')<p class="field-error">{{ $message }}</p>@enderror</div>
                        </div>
                        <div class="form-row">
                            <div><label class="form-label" for="phone">Phone</label><input class="form-control" id="phone" name="phone" maxlength="32" value="{{ old('phone', $publisherProfile?->phone) }}">@error('phone')<p class="field-error">{{ $message }}</p>@enderror</div>
                            <div><label class="form-label" for="currency">Preferred currency</label><select class="form-select" id="currency" name="currency"><option value="">Select currency</option>@foreach (['EUR', 'USD', 'GBP', 'CAD', 'AUD', 'INR', 'SGD', 'AED'] as $currency)<option value="{{ $currency }}" @selected(old('currency', $publisherProfile?->currency) === $currency)>{{ $currency }}</option>@endforeach</select>@error('currency')<p class="field-error">{{ $message }}</p>@enderror</div>
                        </div>
                        <div class="form-row">
                            <div><label class="form-label" for="number_of_sites">Number of sites</label><input class="form-control" id="number_of_sites" name="number_of_sites" type="number" min="0" max="100000" value="{{ old('number_of_sites', $publisherProfile?->number_of_sites) }}">@error('number_of_sites')<p class="field-error">{{ $message }}</p>@enderror</div>
                            <div><label class="form-label" for="do_follow_links">Link types offered</label><select class="form-select" id="do_follow_links" name="do_follow_links"><option value="">Select</option>@foreach (['yes', 'no', 'both'] as $choice)<option value="{{ $choice }}" @selected(old('do_follow_links', $publisherProfile?->do_follow_links) === $choice)>{{ str($choice)->headline() }}</option>@endforeach</select>@error('do_follow_links')<p class="field-error">{{ $message }}</p>@enderror</div>
                        </div>
                        <div class="form-row">
                            <div><label class="form-label" for="owns_sites">Do you own the sites?</label><select class="form-select" id="owns_sites" name="owns_sites"><option value="">Select</option>@foreach (['yes', 'no', 'both'] as $choice)<option value="{{ $choice }}" @selected(old('owns_sites', $publisherProfile?->owns_sites) === $choice)>{{ str($choice)->headline() }}</option>@endforeach</select>@error('owns_sites')<p class="field-error">{{ $message }}</p>@enderror</div>
                            <div><label class="form-label" for="already_selling_articles">Already selling articles?</label><select class="form-select" id="already_selling_articles" name="already_selling_articles"><option value="">Select</option>@foreach (['yes', 'no'] as $choice)<option value="{{ $choice }}" @selected(old('already_selling_articles', $publisherProfile?->already_selling_articles) === $choice)>{{ str($choice)->headline() }}</option>@endforeach</select>@error('already_selling_articles')<p class="field-error">{{ $message }}</p>@enderror</div>
                        </div>
                        <h3 class="profile-subheading" id="payout-details">Publisher payout account</h3>
                        <p>Bank account details are encrypted at rest. Transfers are unavailable until an admin verifies your payout account.</p>
                        @if ($publisherProfile?->payout_account_verified_at)
                            <p class="text-success">Payout account verified.</p>
                        @else
                            <p class="text-warning">Payout account not yet verified.</p>
                        @endif
                        @if ($publisherProfile?->payout_account_number)
                            <dl class="profile-account-summary">
                                <div><dt>Account holder</dt><dd>{{ $publisherProfile->payout_account_holder_name }}</dd></div>
                                <div><dt>Bank</dt><dd>{{ $publisherProfile->payout_bank_name }}</dd></div>
                                <div><dt>Account number</dt><dd>Ending in {{ substr($publisherProfile->payout_account_number, -4) }}</dd></div>
                                <div><dt>IFSC</dt><dd>{{ $publisherProfile->payout_ifsc_code }}</dd></div>
                                <div><dt>Account type</dt><dd>{{ str($publisherProfile->payout_account_type)->headline() }}</dd></div>
                            </dl>
                            <p>To replace the bank account, enter the new account number and all bank details below.</p>
                        @endif
                        <div><label class="form-label" for="payout_account_holder_name">Account holder name</label><input class="form-control" id="payout_account_holder_name" name="payout_account_holder_name" maxlength="255" value="{{ old('payout_account_holder_name', $publisherProfile?->payout_account_holder_name) }}" autocomplete="off">@error('payout_account_holder_name')<p class="field-error">{{ $message }}</p>@enderror</div>
                        <div class="form-row">
                            <div><label class="form-label" for="payout_bank_name">Bank name</label><input class="form-control" id="payout_bank_name" name="payout_bank_name" maxlength="255" value="{{ old('payout_bank_name', $publisherProfile?->payout_bank_name) }}" autocomplete="off">@error('payout_bank_name')<p class="field-error">{{ $message }}</p>@enderror</div>
                            <div><label class="form-label" for="payout_account_type">Account type</label><select class="form-select" id="payout_account_type" name="payout_account_type"><option value="">Select account type</option>@foreach (['savings', 'current'] as $type)<option value="{{ $type }}" @selected(old('payout_account_type', $publisherProfile?->payout_account_type) === $type)>{{ str($type)->headline() }}</option>@endforeach</select>@error('payout_account_type')<p class="field-error">{{ $message }}</p>@enderror</div>
                        </div>
                        <div class="form-row">
                            <div><label class="form-label" for="payout_account_number">Account number</label><input class="form-control" id="payout_account_number" name="payout_account_number" type="password" inputmode="numeric" autocomplete="new-password">@error('payout_account_number')<p class="field-error">{{ $message }}</p>@enderror</div>
                            <div><label class="form-label" for="payout_account_number_confirmation">Confirm account number</label><input class="form-control" id="payout_account_number_confirmation" name="payout_account_number_confirmation" type="password" inputmode="numeric" autocomplete="new-password">@error('payout_account_number_confirmation')<p class="field-error">{{ $message }}</p>@enderror</div>
                        </div>
                        <div><label class="form-label" for="payout_ifsc_code">IFSC code</label><input class="form-control" id="payout_ifsc_code" name="payout_ifsc_code" maxlength="11" value="{{ old('payout_ifsc_code', $publisherProfile?->payout_ifsc_code) }}" autocomplete="off">@error('payout_ifsc_code')<p class="field-error">{{ $message }}</p>@enderror</div>
                        <div><label class="form-label" for="payout_upi_id">UPI ID (optional)</label><input class="form-control" id="payout_upi_id" name="payout_upi_id" maxlength="255" value="{{ old('payout_upi_id', $publisherProfile?->payout_upi_id) }}" autocomplete="off">@error('payout_upi_id')<p class="field-error">{{ $message }}</p>@enderror</div>
                        @if ($publisherProfile?->razorpay_linked_account_id)
                            <p>Razorpay linked account saved ({{ substr($publisherProfile->razorpay_linked_account_id, 0, 4) }}…{{ substr($publisherProfile->razorpay_linked_account_id, -4) }}).</p>
                        @endif
                        <div><label class="form-label" for="razorpay_linked_account_id">Razorpay Linked Account ID (optional)</label><input class="form-control" id="razorpay_linked_account_id" name="razorpay_linked_account_id" maxlength="255" value="{{ old('razorpay_linked_account_id') }}" autocomplete="off">@error('razorpay_linked_account_id')<p class="field-error">{{ $message }}</p>@enderror<small class="form-hint">Only use an account ID approved and enabled for Razorpay Route transfers.</small></div>
                    @endif
                    @if (! $user->hasVerifiedEmail())
                        <p class="mb-0">Your email address is not verified. <button class="btn btn-link p-0 align-baseline" form="send-verification" type="submit">Resend verification email</button></p>
                    @endif
                    <button class="btn btn-primary align-self-start" type="submit">Save profile</button>
                </form>
                <form id="send-verification" method="POST" action="{{ route('verification.send') }}">@csrf</form>
            </section>
            <section class="profile-section">
                <h2>Switch account type</h2>
                <p>Your profile data, websites, and orders will be kept. You can switch back at any time.</p>
                <form method="POST" action="{{ route('profile.switch-role') }}" onsubmit="return confirm('Switch account type? Your existing profile, websites, and orders will be kept.')">
                    @csrf
                    <button class="btn btn-primary" type="submit">Switch to {{ $user->role === \App\Enums\UserRole::Publisher ? 'buyer' : 'publisher' }}</button>
                </form>
            </section>
            <section class="profile-section">
                <h2>Change password</h2>
                <p>Use a strong, unique password to keep your account secure.</p>
                <form method="POST" action="{{ route('password.update') }}" class="form-stack">
                    @csrf
                    @method('PUT')
                    <div><label class="form-label" for="current_password">Current password</label><input class="form-control" id="current_password" name="current_password" type="password" autocomplete="current-password">@error('current_password', 'updatePassword')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label class="form-label" for="new_password">New password</label><input class="form-control" id="new_password" name="password" type="password" autocomplete="new-password">@error('password', 'updatePassword')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <div><label class="form-label" for="password_confirmation">Confirm new password</label><input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password"></div>
                    <button class="btn btn-primary align-self-start" type="submit">Update password</button>
                </form>
            </section>
            <section class="profile-section">
                <h2>Delete account</h2>
                <p>Deleting your account permanently removes it and associated profile data.</p>
                <form method="POST" action="{{ route('profile.destroy') }}" class="form-stack" onsubmit="return confirm('Permanently delete your account?')">
                    @csrf
                    @method('DELETE')
                    <div><label class="form-label" for="delete_password">Confirm with your password</label><input class="form-control" id="delete_password" name="password" type="password" required autocomplete="current-password">@error('password', 'userDeletion')<p class="field-error">{{ $message }}</p>@enderror</div>
                    <button class="btn btn-danger align-self-start" type="submit">Delete account</button>
                </form>
            </section>
        </div>
    </section>
@endsection
