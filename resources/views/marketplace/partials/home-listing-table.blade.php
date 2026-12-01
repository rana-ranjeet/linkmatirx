<div class="home-listing-table-scroll" tabindex="0" role="region" aria-label="Featured website listings">
    <table class="home-listing-table">
        <thead>
            <tr>
                <th scope="col">Website</th>
                <th scope="col"><span class="home-listing-tool-badge home-listing-tool-semrush">SEMRUSH</span><span>AS</span></th>
                <th scope="col"><span class="home-listing-tool-badge home-listing-tool-moz">MOZ</span><span>DA</span></th>
                <th scope="col"><span class="home-listing-tool-badge home-listing-tool-ahrefs">ahrefs</span><span>DR</span></th>
                <th scope="col"><span class="home-listing-tool-badge home-listing-tool-ahrefs">ahrefs</span><span>Ahrefs Traffic</span></th>
                <th scope="col"><span class="home-listing-tool-badge home-listing-tool-semrush">SEMRUSH</span><span>SemRush Traffic</span></th>
                <th scope="col"><span class="home-listing-tool-badge home-listing-tool-ahrefs">ahrefs</span><span>Traffic By Country</span></th>
                <th scope="col">Link Type</th>
                <th scope="col">Price</th>
                <th scope="col">Order Now</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($websites as $website)
                @include('marketplace.partials.home-listing-table-row', ['website' => $website])
            @endforeach
        </tbody>
    </table>
</div>
