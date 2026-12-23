<?php

namespace App\Http\Controllers;

use App\Models\Website;
use App\Services\WebsiteMarketplaceQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MarketplaceController extends Controller
{
    public function index(Request $request, WebsiteMarketplaceQuery $marketplace): View
    {
        $filters = $marketplace->validateFilters($request);

        return view('marketplace.index', [
            ...$marketplace->listing($filters),
            'categories' => $marketplace->categories(),
            'currencies' => $marketplace->currencies(),
            'filters' => $filters,
        ]);
    }

    public function show(Website $website): View
    {
        abort_unless(Website::approved()->whereKey($website->getKey())->exists(), 404);

        $website->load([
            'category',
            'publisher.customQrCode' => fn ($query) => $query->visibleToBuyers(),
        ]);

        return view('marketplace.show', compact('website'));
    }
}
