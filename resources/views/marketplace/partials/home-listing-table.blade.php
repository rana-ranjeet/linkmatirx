<div class="home-listing-table-scroll" tabindex="0" role="region" aria-label="Featured website listings">
    <div class="home-listing-scroll-hint" aria-hidden="true">Swipe to view all columns</div>
    <table class="home-listing-table">
        <thead>
            <tr>
                <th scope="col">Website</th>
                <th scope="col"><span class="home-listing-tool-badge home-listing-tool-moz">MOZ</span><span>DA</span></th>
                <th scope="col"><span class="home-listing-tool-badge home-listing-tool-moz">MOZ</span><span>PA</span></th>
                <th scope="col"><span class="home-listing-tool-badge home-listing-tool-moz">MOZ</span><span>Spam</span></th>
                <th scope="col"><span class="home-listing-tool-badge home-listing-tool-ahrefs">ahrefs</span><span>DR</span></th>
                <th scope="col"><span class="home-listing-tool-badge home-listing-tool-ahrefs">ahrefs</span><span>UR</span></th>
                <th scope="col"><span class="home-listing-tool-badge home-listing-tool-ahrefs">ahrefs</span><span>Traffic</span></th>
                <th scope="col"><span class="home-listing-tool-badge home-listing-tool-ahrefs">ahrefs</span><span>Traffic by Country</span></th>
                <th scope="col">Link Type</th>
                <th scope="col">Accepted Content</th>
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
