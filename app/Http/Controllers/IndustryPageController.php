<?php

namespace App\Http\Controllers;

use App\Services\WebsiteMarketplaceQuery;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IndustryPageController extends Controller
{
    public function show(Request $request, string $slug, WebsiteMarketplaceQuery $marketplace): View
    {
        $industry = config("industries.{$slug}");

        abort_if($industry === null, 404);

        $label = $industry['label'];
        $landing = $industry['real_estate']
            ?? $industry['literature_page']
            ?? $industry['humor_page']
            ?? $industry['hardware_development_page']
            ?? $industry['gaming_page']
            ?? $industry['gadgets_page']
            ?? $industry['equipment_page']
            ?? $industry['entertainment_page']
            ?? $industry['culture_page']
            ?? $industry['computers_page']
            ?? $industry['art_photography_page']
            ?? $industry['books_page']
            ?? $industry['animals_pets_page']
            ?? $industry['lifestyle_page']
            ?? $industry['beauty_page']
            ?? $industry['finance_page']
            ?? $industry['health_page']
            ?? $industry['automotive_page']
            ?? $industry['crypto_page']
            ?? $industry['law_page']
            ?? $industry['manufacturing_page']
            ?? $industry['construction_page']
            ?? $industry['internet_page']
            ?? $industry['ecommerce_page']
            ?? $industry['travel_page']
            ?? $industry['home_family_page']
            ?? $industry['kids_page']
            ?? $industry['men_page']
            ?? $industry['women_page']
            ?? $industry['sports_page']
            ?? null;
        $industry['title'] ??= "{$label} Link Building Sites – Guest Posts for {$label} Businesses";
        $industry['listTitle'] = $landing['list_title'] ?? "Explore {$label} Guest Post Sites";
        $industry['definition'] ??= "A {$label} guest post is an article published on a website whose subject and readers are relevant to {$industry['context']}. A useful placement starts with a topic that fits the host publication and provides genuine information to its audience.";
        $industry['importance'] ??= "Relevant publishing can introduce your work to readers already interested in {$industry['context']}. Focus on editorial fit and useful information rather than treating a backlink as a guarantee of higher rankings or traffic.";
        $industry['faqs'] = $industry['faqs'] ?? $landing['faqs'] ?? [
            [
                'question' => "What is a {$label} guest post?",
                'answer' => "It is an article for a publisher whose coverage relates to {$industry['context']}. The subject, audience, and editorial standards should fit the host website.",
            ],
            [
                'question' => "How much does a {$label} guest post cost?",
                'answer' => 'Prices depend on the publisher and the service offered. Review each marketplace listing for its current price and requirements before ordering.',
            ],
            [
                'question' => "How do I choose a {$label} publisher?",
                'answer' => "Review its subject matter, audience, listing details, and publishing requirements. Choose a site where your topic would be useful to readers.",
            ],
            [
                'question' => 'Will a guest post guarantee better rankings?',
                'answer' => 'No. Search rankings depend on many factors, and no placement can guarantee a particular result. Prioritize a relevant publication and useful content.',
            ],
            [
                'question' => 'How long does publication take?',
                'answer' => 'Timing depends on the publisher’s schedule and editorial review. Check the listing details and confirm expectations before placing an order.',
            ],
            [
                'question' => 'Can I provide my own article?',
                'answer' => 'Review the selected listing and checkout options for content requirements. Where available, you can submit your own content for publisher review.',
            ],
        ];

        $filters = $marketplace->validateFilters($request);
        $filters['category'] = $slug;

        return view('public.industries.show', [
            ...$marketplace->listing($filters),
            'categories' => $marketplace->categories(),
            'currencies' => $marketplace->currencies(),
            'filters' => $filters,
            'slug' => $slug,
            'industry' => $industry,
            'landing' => $landing,
        ]);
    }
}
