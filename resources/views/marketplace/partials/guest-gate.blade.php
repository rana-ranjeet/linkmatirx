@if ($guestLimitReached)
    <aside class="guest-results-gate" aria-labelledby="guest-results-heading">
        <div>
            <h2 id="guest-results-heading">Want to see more websites?</h2>
            <p>You’ve seen the first 5 matching websites. Log in to browse the rest of these results.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('login') }}">Log in to see more</a>
    </aside>
@endif
