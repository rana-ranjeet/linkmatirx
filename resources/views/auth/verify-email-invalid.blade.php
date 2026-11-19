<x-guest-layout>
    <div class="auth-heading">
        <p class="eyebrow">Verification link unavailable</p>
        <h1>Link expired or invalid</h1>
        <p>This verification link is invalid or has expired. Enter your email address to request a new link.</p>
    </div>
    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @error('email')
        <div class="alert alert-danger">{{ $message }}</div>
    @enderror
    <form method="POST" action="{{ route('verification.send') }}" class="form-stack">
        @csrf
        <div>
            <label class="form-label" for="email">Email address</label>
            <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email">
        </div>
        <button class="btn btn-primary w-100" type="submit">Resend Verification Email</button>
    </form>
</x-guest-layout>
