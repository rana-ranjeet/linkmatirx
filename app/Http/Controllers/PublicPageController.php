<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicPageController extends Controller
{
    public function __invoke(Request $request): View
    {
        $pages = [
            'services' => [
                'eyebrow' => 'Publisher marketplace',
                'title' => 'Publishing services, in one place',
                'intro' => 'Find websites offering sponsored articles and link insertion. Each publisher sets their own listing details and service price.',
                'cards' => [
                    ['title' => 'Guest posts', 'body' => 'Compare publisher requirements and pricing, then share the brief and destination URL for your campaign.'],
                    ['title' => 'Link insertion', 'body' => 'Find approved publisher listings that offer link insertion and review their current prices.'],
                    ['title' => 'Publisher partnerships', 'body' => 'Publishers can list multiple websites and submit changes for review before they appear publicly.'],
                ],
                'cta' => 'Explore the marketplace',
                'route' => 'marketplace.index',
            ],
            'how-it-works' => [
                'eyebrow' => 'How it works',
                'title' => 'A clear path from discovery to delivery',
                'intro' => 'LINKMETRICS brings advertisers and publishers together around transparent website listings and an organized collaboration process.',
                'cards' => [
                    ['title' => '01 · Find a fit', 'body' => 'Search approved publisher websites by niche, country, language, service, metrics, and price.'],
                    ['title' => '02 · Review the listing', 'body' => 'Check the publisher description, service options, and available provider-sourced metrics.'],
                    ['title' => '03 · Work with confidence', 'body' => 'Save publishers, place an order through secure Stripe Checkout, and track payment status in your role-specific workspace.'],
                ],
                'cta' => 'Browse publisher websites',
                'route' => 'marketplace.index',
            ],
            'pricing' => [
                'eyebrow' => 'Transparent pricing',
                'title' => 'Compare prices set by publishers',
                'intro' => 'Placement prices vary by website and service. Listings show the publisher’s price and currency; LINKMETRICS does not invent ratings, traffic, or service fees.',
                'cards' => [
                    ['title' => 'Guest post pricing', 'body' => 'See the listed guest post price on each approved website that offers the service.'],
                    ['title' => 'Link insertion pricing', 'body' => 'Compare insertion prices independently. A publisher may offer one service, both services, or neither.'],
                    ['title' => 'Payment processing', 'body' => 'Advertisers pay the publisher-listed price through Stripe. Any future platform fee must be disclosed separately before checkout.'],
                ],
                'cta' => 'Compare live listings',
                'route' => 'marketplace.index',
            ],
            'about' => [
                'eyebrow' => 'About LinkMetrics',
                'title' => 'About Us – LinkMetrics',
                'intro' => 'LinkMetrics is a guest posting and link building marketplace created to help businesses, SEO agencies, and bloggers discover niche-relevant publishers and manage content-placement orders. Launched in 2025, the platform brings publisher listings, service details, and ordering workflows together in one place.',
                'sections' => [
                    [
                        'title' => 'Why LinkMetrics Was Created',
                        'paragraphs' => [
                            'Traditional link building can involve time-consuming outreach, unclear pricing, and publisher information that is difficult to compare. LinkMetrics was created to make publisher discovery and placement workflows easier to navigate.',
                            'Relevant editorial coverage may help a business reach an interested audience, but links alone do not guarantee higher search rankings, domain metrics, traffic, or sales. We encourage users to prioritize relevance, useful content, and clear publisher terms over short-term promises.',
                        ],
                    ],
                    [
                        'title' => 'What LinkMetrics Does',
                        'paragraphs' => [
                            'LinkMetrics connects buyers looking for publishing opportunities with website owners who want to list their services. Buyers can browse approved websites by niche, review the information and available metrics on each listing, select an offered service, and follow order updates through the platform.',
                        ],
                        'cards' => [
                            ['title' => 'For buyers', 'body' => 'Business owners, agencies, and marketers can compare publisher descriptions, service options, prices, and metrics where available. Buyers submit their content requirements through the order workflow; publication timing and link attributes depend on the listing and publisher terms.'],
                            ['title' => 'For publishers', 'body' => 'Website owners can submit eligible sites for review, create service listings, and receive orders from buyers. Publishers manage their listing details and fulfillment through their account workflow.'],
                        ],
                    ],
                    [
                        'title' => 'Niche-Focused Guest Posting Across Multiple Industries',
                        'paragraphs' => [
                            'The marketplace includes publisher listings across a range of industries. Browse the current industry pages below, then review each publisher’s subject matter, audience information, service details, and requirements. Metric availability varies; where supplied, metrics should be considered alongside the publisher’s content and listing details.',
                        ],
                        'links' => [
                            ['label' => 'Business', 'route' => 'industries.business'],
                            ['label' => 'Technology', 'route' => 'industries.technology'],
                            ['label' => 'Finance', 'route' => 'industries.finance'],
                            ['label' => 'Crypto', 'route' => 'industries.crypto'],
                            ['label' => 'Health', 'route' => 'industries.health-wellness'],
                            ['label' => 'Education', 'route' => 'industries.education'],
                            ['label' => 'Real Estate', 'route' => 'industries.real-estate'],
                            ['label' => 'Travel', 'route' => 'industries.travel'],
                            ['label' => 'Fashion', 'route' => 'industries.fashion'],
                            ['label' => 'Sports', 'route' => 'industries.sports'],
                            ['label' => 'Internet', 'route' => 'industries.internet'],
                            ['label' => 'Home & Family', 'route' => 'industries.home-family'],
                            ['label' => 'Construction & Repairs', 'route' => 'industries.construction'],
                            ['label' => 'Manufacturing', 'route' => 'industries.manufacturing'],
                            ['label' => 'Agriculture', 'route' => 'industries.agriculture'],
                            ['label' => 'Automotive', 'route' => 'industries.automotive'],
                        ],
                    ],
                    [
                        'title' => 'Who LinkMetrics Is For',
                        'paragraphs' => [
                            'LinkMetrics is designed for people and teams looking to discover publishing opportunities and manage campaigns in one place.',
                        ],
                        'cards' => [
                            ['title' => 'Business owners', 'body' => 'Entrepreneurs and brands can explore publishers relevant to their products, services, and audiences.'],
                            ['title' => 'SEO and guest post agencies', 'body' => 'Agencies can compare listings and organize publishing orders across client campaigns.'],
                            ['title' => 'Bloggers and marketers', 'body' => 'Content creators and marketers can find publishers whose topics and readers align with their work.'],
                        ],
                    ],
                    [
                        'title' => 'Our Approach to Quality & Trust',
                        'paragraphs' => [
                            'Public listings are reviewed before appearing in search, and website ownership is technically verified. Listings distinguish available information from metrics that have not been supplied. When SEO metrics are shown, their provider and update date are included where available.',
                            'Publisher details and metrics can help users make comparisons, but they are not guarantees of editorial quality, organic traffic, or search performance. Choose relevant content, review each publisher’s terms, and follow applicable disclosure and link-attribute requirements.',
                        ],
                    ],
                    [
                        'title' => 'Our Mission',
                        'paragraphs' => [
                            'Our mission is to make guest posting and publisher discovery simpler and more transparent for businesses, agencies, bloggers, and publishers. We aim to provide a marketplace where users can review available details, make informed choices, and manage publishing workflows with clear expectations.',
                        ],
                    ],
                    [
                        'title' => 'LinkMetrics: One Platform for Smarter Link Building',
                        'paragraphs' => [
                            'LinkMetrics brings niche-focused publisher listings, service information, and order management together. Whether you are a business exploring publishing options, an agency coordinating campaigns, or a publisher offering services, the marketplace provides one place to discover opportunities and manage the process.',
                        ],
                    ],
                    [
                        'title' => 'Team Members',
                        'paragraphs' => [
                            'Meet the LinkMetrics experts. Our team brings together SEO knowledge, link building experience, and a focus on publisher relevance and clear campaign workflows. From platform development to listing review and order support, the team works to help buyers and publishers use the marketplace with confidence.',
                        ],
                    ],
                ],
                'cta' => 'See the marketplace',
                'route' => 'marketplace.index',
            ],
            'faqs' => [
                'eyebrow' => 'Frequently asked questions',
                'title' => 'A few things to know',
                'intro' => 'Here are answers about the marketplace as it works today.',
                'cards' => [
                    ['title' => 'Are all websites public?', 'body' => 'No. Only active websites approved by an administrator and technically verified for ownership appear in public search. An authorized administrator can explicitly override verification and that decision is audited.'],
                    ['title' => 'Where do SEO metrics come from?', 'body' => 'Metrics are displayed only when supplied with a named provider and update date. Missing values show “Not available.”'],
                    ['title' => 'Can I order a placement right now?', 'body' => 'Approved listings with a guest post or link insertion price can be ordered through Stripe by a verified advertiser account.'],
                    ['title' => 'How do I list my website?', 'body' => 'Create a publisher account, verify your email, submit your website for administrator review, then add the generated ownership-verification meta tag to your homepage.'],
                ],
                'cta' => 'Browse websites',
                'route' => 'marketplace.index',
            ],
            'privacy' => [
                'eyebrow' => 'Privacy',
                'title' => 'Privacy Policy',
                'intro' => 'LinkMetrics is committed to protecting information you provide while using our platform. This policy explains what information we collect, how we use it, and the choices available to you.',
                'cards' => [],
                'cta' => 'Contact LINKMETRICS',
                'route' => 'contact',
            ],
            'disclaimer' => [
                'eyebrow' => 'Legal',
                'title' => 'Disclaimer',
                'intro' => 'Please read this Disclaimer carefully before using the LinkMetrics platform.',
                'cards' => [],
                'cta' => 'Contact us',
                'route' => 'contact',
            ],
            'terms' => [
                'eyebrow' => 'Terms',
                'title' => 'Terms of service',
                'intro' => 'This project is in development. Production use requires reviewed terms covering marketplace responsibilities, payments, publisher content, disputes, and applicable law.',
                'cards' => [],
                'cta' => 'Contact LINKMETRICS',
                'route' => 'contact',
            ],
            'refund-policy' => [
                'eyebrow' => 'Refunds',
                'title' => 'Refund policy',
                'intro' => 'Payments are processed by Stripe. Refund eligibility and disputes are handled under the published terms and should be agreed with the publisher before fulfillment begins.',
                'cards' => [],
                'cta' => 'Contact LINKMETRICS',
                'route' => 'contact',
            ],
            'cookie-policy' => [
                'eyebrow' => 'Cookies',
                'title' => 'Cookie notice',
                'intro' => 'This preview uses essential application cookies for secure sessions. Configure and disclose any additional analytics or advertising cookies before enabling them in production.',
                'cards' => [],
                'cta' => 'Contact LINKMETRICS',
                'route' => 'contact',
            ],
        ];

        $serviceSlug = $request->route('page');
        $servicePages = [
            'guest-post' => [
                'title' => 'Guest Posting Sites – Find Relevant Guest Post Websites',
                'intro' => 'Discover publisher websites for guest post opportunities across a range of niches. Compare each listing’s subject matter, services, prices, and available metrics, then review the publisher’s requirements before ordering. Relevant, useful content can help introduce your work to new readers, but no placement guarantees rankings, traffic, or sales.',
                'eyebrow' => 'Guest Posts',
                'featuresTitle' => 'Explore guest post opportunities',
                'features' => [
                    ['title' => 'Browse by niche', 'body' => 'Explore publisher listings across industries such as technology, finance, travel, health, business, and education. Availability depends on current listings.'],
                    ['title' => 'Compare listing details', 'body' => 'Review each publisher’s description, available services, price, editorial requirements, and metrics where supplied. Metric sources and update dates may vary.'],
                    ['title' => 'Check link and content terms', 'body' => 'Review the listing and confirm article requirements, link attributes, disclosures, and placement terms with the publisher before ordering.'],
                    ['title' => 'Follow order updates', 'body' => 'Submit your content requirements through the order workflow and track status updates in your account.'],
                ],
                'stepsTitle' => 'How to find and order a guest post',
                'steps' => [
                    ['title' => 'Browse publishers', 'body' => 'Search available marketplace listings by niche and compare the information shown for each website.'],
                    ['title' => 'Review the listing', 'body' => 'Check the publisher’s coverage, service options, current price, content requirements, and any supplied metrics.'],
                    ['title' => 'Submit your content', 'body' => 'Choose an available service and provide original content or other requirements supported by the order form.'],
                    ['title' => 'Track your order', 'body' => 'Follow status updates in your account and review publication details when they are provided.'],
                ],
                'includesTitle' => 'What to review before you order',
                'includes' => [
                    'Publisher coverage, audience fit, listing details, and content guidelines.',
                    'The current price and included service shown on the listing and at checkout.',
                    'Link attributes, sponsorship disclosures, and publication terms confirmed with the publisher.',
                    'Metric source and update date where available; metrics do not guarantee editorial quality or search performance.',
                    'Applicable order, payment, and refund terms before completing checkout.',
                ],
                'faqs' => [
                    ['question' => 'What is a guest posting site?', 'answer' => 'It is a website or publication that accepts articles from external contributors. Review its coverage and editorial requirements to see whether your content is a good fit.'],
                    ['question' => 'Can guest posting improve my SEO?', 'answer' => 'A relevant article may introduce your work to interested readers, but no guest post or backlink guarantees higher rankings or organic traffic. Follow applicable search-engine guidance and publisher policies.'],
                    ['question' => 'Are free guest posting sites available?', 'answer' => 'Prices and services vary by listing. Check current marketplace listings for the available options; do not assume a placement is free unless the listing clearly says so.'],
                    ['question' => 'Will I receive a dofollow backlink?', 'answer' => 'Link attributes depend on the publisher and placement. Confirm the link type and disclosure requirements before ordering; dofollow links are not guaranteed.'],
                    ['question' => 'Can I submit my own article?', 'answer' => 'Content options depend on the selected listing and order form. Where publisher-provided articles are accepted, submit original content for review.'],
                    ['question' => 'How long does publication take?', 'answer' => 'Timing depends on the publisher’s schedule and editorial review. Check the listing details and confirm expectations before ordering.'],
                    ['question' => 'Are the websites owned by LinkMetrics?', 'answer' => 'The marketplace connects buyers with publisher listings; individual websites may be operated by their respective publishers. Review each listing for details.'],
                    ['question' => 'What if my guest post is not published?', 'answer' => 'Review the order status and applicable platform and publisher terms. Refund or other resolution options depend on the order details and policies.'],
                ],
                'ctaTitle' => 'Find a publisher that fits your topic',
                'ctaText' => 'Browse current listings, compare publisher details, and review the terms before placing an order.',
                'primaryLabel' => 'Browse the Marketplace', 'primaryRoute' => 'link-marketplace',
                'secondaryLabel' => 'Create an Account', 'secondaryRoute' => 'register',
            ],
            'niche-edits' => [
                'title' => 'Niche Edits – Contextual Link Insertion Opportunities',
                'intro' => 'Explore publisher listings that offer link insertions in existing articles. Compare each website’s topic, service details, price, and requirements, then submit the published article URL and proposed edit for publisher review. A link insertion does not guarantee rankings, traffic, or lasting placement.',
                'eyebrow' => 'Niche Edits',
                'featuresTitle' => 'Explore link insertion opportunities',
                'features' => [
                    ['title' => 'Choose relevant publishers', 'body' => 'Browse listings and review the publisher’s subject matter and audience before selecting a placement.'],
                    ['title' => 'Review the existing page', 'body' => 'Submit the published article URL and proposed text so the publisher can assess whether the change fits the page.'],
                    ['title' => 'See listing terms', 'body' => 'Check the listed service, price, and requirements. Confirm link attributes, disclosures, and placement terms before ordering.'],
                    ['title' => 'Track order updates', 'body' => 'Follow the request through your account and review publication details when the publisher provides them.'],
                ],
                'stepsTitle' => 'How to request a niche edit',
                'steps' => [
                    ['title' => 'Browse link insertion listings', 'body' => 'Find publishers currently offering link insertion and compare their subject matter and service details.'],
                    ['title' => 'Provide the page and edit', 'body' => 'Submit the existing article URL, its current sentence, your proposed sentence, anchor text, and destination URL.'],
                    ['title' => 'Wait for publisher review', 'body' => 'The publisher decides whether the proposed edit is relevant and meets its editorial and placement requirements.'],
                    ['title' => 'Follow the order', 'body' => 'Track status updates in your account and check the resulting page if the edit is approved and published.'],
                ],
                'includesTitle' => 'What to confirm before ordering',
                'includes' => [
                    'That the selected publisher offers link insertion and the listing is currently available.',
                    'The existing page URL, proposed replacement text, anchor text, and destination URL.',
                    'The current price, publisher approval requirements, and applicable order terms.',
                    'Link attributes and paid-placement disclosures; do not assume a dofollow link.',
                    'Whether the publisher offers any retention terms; an existing page or link is not guaranteed to remain unchanged permanently.',
                    'Paid links should follow applicable search-engine policies and may need a sponsored or nofollow attribute.',
                ],
                'faqs' => [
                    ['question' => 'What is a niche edit?', 'answer' => 'A niche edit is a requested link insertion or content update on an existing published page. The publisher reviews whether the proposed change fits its article and editorial policies.'],
                    ['question' => 'How is a niche edit different from a guest post?', 'answer' => 'A guest post is new contributed content. A niche edit requests a change to an existing article; availability and approval depend on the publisher.'],
                    ['question' => 'Will a niche edit improve my rankings?', 'answer' => 'No outcome is guaranteed. Search performance depends on many factors, and a link insertion does not ensure better rankings, traffic, or sales.'],
                    ['question' => 'What information do I need to submit?', 'answer' => 'The order form requests the existing published-page URL, current sentence, proposed sentence with the link, anchor text, and destination URL.'],
                    ['question' => 'Will I get a dofollow link?', 'answer' => 'Link attributes depend on the publisher and placement. Confirm the attribute and any disclosure requirements before ordering; dofollow links are not guaranteed.'],
                    ['question' => 'How long will an inserted link stay live?', 'answer' => 'The page and link remain subject to the publisher’s policies and future edits. Review the listing terms and confirm any retention commitment before ordering.'],
                    ['question' => 'How long does a link insertion take?', 'answer' => 'Timing depends on publisher review and availability. Check the listing details and follow order updates in your account.'],
                    ['question' => 'What happens if the publisher declines the edit?', 'answer' => 'Review the order status and applicable platform and publisher terms. Any next steps depend on the order details and policies.'],
                ],
                'ctaTitle' => 'Find a relevant link insertion listing',
                'ctaText' => 'Compare available publishers and review their requirements before submitting an edit request.',
                'primaryLabel' => 'Browse the Marketplace', 'primaryRoute' => 'link-marketplace',
                'secondaryLabel' => 'Create an Account', 'secondaryRoute' => 'register',
            ],
            'pr-website' => [
                'title' => 'PR Website',
                'intro' => 'Get your story published on premium news and media websites — high-authority publications with fixed, transparent prices. Choose the publication, send your article, and receive the live link with a full report.',
                'eyebrow' => 'PR Websites',
                'featuresTitle' => 'Why publish on PR websites?',
                'features' => [
                    ['title' => 'Premium publications', 'body' => 'Established news and media websites with high DA and DR — the kind of domains that are normally impossible to reach directly.'],
                    ['title' => 'One fixed price', 'body' => 'Each publication has a single fixed price shown upfront. No content-type pricing, no negotiation, no surprises at checkout.'],
                    ['title' => 'Editorial review', 'body' => 'Your article is checked against the publication editorial guidelines before it goes live, so placements stay natural and safe.'],
                    ['title' => 'Live link & report', 'body' => 'When your story is published you receive the live URL and a completion report in your dashboard — every step tracked.'],
                ],
                'stepsTitle' => 'How it works',
                'steps' => [
                    ['title' => 'Pick a publication', 'body' => 'Compare PR websites, DA, DR, price, turnaround time and editorial guidelines.'],
                    ['title' => 'Send your article', 'body' => 'Write or upload your story, add a featured image and notes. One fixed price — pay from your wallet.'],
                    ['title' => 'Publication review', 'body' => 'The publication checks your article against its editorial guidelines. If it cannot run, you are refunded in full to your wallet.'],
                    ['title' => 'Published', 'body' => 'Your story goes live on the publication and the live link lands in your dashboard with a full report.'],
                ],
                'includesTitle' => 'Publications',
                'includes' => ['Fixed prices before GST', 'Editorial review and live link report', 'Fixed turnaround time for every publication'],
                'faqs' => [
                    ['question' => 'What is the difference between PR Websites and PR Packages?', 'answer' => 'PR Websites are individual publication placements. PR Packages distribute one press release across a news network.'],
                    ['question' => 'Is the price really fixed?', 'answer' => 'Yes. Each PR website publication shows a fixed transparent price before checkout.'],
                    ['question' => 'What kind of content can I publish?', 'answer' => 'Publishable content must follow the selected publication editorial guidelines.'],
                    ['question' => 'How long does publication take?', 'answer' => 'The turnaround time is shown on each publication listing.'],
                    ['question' => 'What if the publication rejects my article?', 'answer' => 'The order is refunded in full to your LinkMetrics wallet.'],
                ],
                'ctaTitle' => 'Ready to get featured?',
                'ctaText' => 'Create your free account and order your first PR placement today — payment stays protected until your story is live.',
                'primaryLabel' => 'Create Free Account', 'primaryRoute' => 'register',
                'secondaryLabel' => 'See PR Packages', 'secondaryRoute' => 'pr-package',
            ],
            'pr-package' => [
                'title' => 'Press Release Distribution Services – Reach Relevant Media with LinkMetrics',
                'intro' => 'Share company announcements, product updates, and other news through press release distribution packages. Compare available publication networks, industry options, package terms, and reporting before choosing a service. Coverage, publication, timing, and link attributes depend on the selected package and publisher.',
                'eyebrow' => 'Press Release Distribution',
                'featuresTitle' => 'Press release distribution options',
                'features' => [
                    ['title' => 'Industry-focused options', 'body' => 'Compare available packages for topics such as technology, business, finance, startups, and blockchain. Check the selected package’s network and eligibility before ordering.'],
                    ['title' => 'Regional coverage', 'body' => 'Review package details for global, regional, or India-focused distribution options where available.'],
                    ['title' => 'Editorial review', 'body' => 'Submit a release for review against the selected service’s requirements. Review does not guarantee acceptance or publication.'],
                    ['title' => 'Publication reporting', 'body' => 'Check what reporting is included in the package, such as live URLs or other completion details, and review the results when provided.'],
                ],
                'stepsTitle' => 'How press release distribution works',
                'steps' => [
                    ['title' => 'Choose a package', 'body' => 'Compare the available network, coverage, price, turnaround information, and publishing terms.'],
                    ['title' => 'Submit your release', 'body' => 'Provide your announcement and any requested headline, images, company details, and supporting information.'],
                    ['title' => 'Editorial review', 'body' => 'The release is reviewed according to the selected service’s requirements. You may be asked to make changes before distribution.'],
                    ['title' => 'Review the report', 'body' => 'Follow order updates and review the publication links or completion information included with the selected service.'],
                ],
                'includesTitle' => 'What to review before ordering',
                'includes' => [
                    'The package’s current price, distribution network, and geographic scope.',
                    'Editorial requirements, content limits, and any revision process.',
                    'Expected turnaround and what counts as a completed placement.',
                    'What reporting is provided and whether live URLs are included.',
                    'Link attributes and disclosure requirements; backlinks and dofollow links are not guaranteed.',
                    'The package’s cancellation, replacement, or refund terms.',
                ],
                'contentSections' => [
                    [
                        'title' => 'What is press release distribution?',
                        'paragraphs' => [
                            'Press release distribution shares a company announcement, product update, or other newsworthy information with media outlets and online publications. It can help an organization present its news to relevant audiences; actual coverage depends on the selected service and publisher.',
                        ],
                    ],
                    [
                        'title' => 'Why brands use press release distribution',
                        'paragraphs' => [
                            'A clear, timely announcement can support media outreach and brand communications. Distribution may help a business reach readers interested in its sector, but it does not guarantee press coverage, backlinks, search rankings, investor interest, or sales.',
                        ],
                        'items' => [
                            'Share company news, launches, and partnerships.',
                            'Reach audiences through relevant industry or regional outlets.',
                            'Support brand awareness and broader public relations efforts.',
                            'Provide journalists and readers with a concise, factual source of information.',
                        ],
                    ],
                    [
                        'title' => 'Press release distribution in India',
                        'paragraphs' => [
                            'If you are targeting audiences in India, compare packages for their stated geographic coverage, language, publisher network, and reporting. Regional options and outlet availability vary by package; review the current details before ordering rather than assuming any specific publication or reach.',
                        ],
                    ],
                    [
                        'title' => 'Best practices for effective distribution',
                        'paragraphs' => [
                            'Write a factual, newsworthy headline and put the most important details first. Include verifiable information, relevant context, and an authorized contact. Choose a package that fits your audience and industry, follow its editorial requirements, and clearly identify promotional claims. Treat distribution as one part of public relations—not as a guarantee of SEO results.',
                        ],
                    ],
                    [
                        'title' => 'Press release distribution vs. guest posting',
                        'paragraphs' => [
                            'Press releases communicate timely announcements and may be distributed through media or syndication networks. Guest posts are contributed articles written for a publication’s audience and editorial format. The services have different purposes; review each publisher’s terms and do not assume that either format guarantees coverage, backlinks, or search performance.',
                        ],
                    ],
                ],
                'faqs' => [
                    ['question' => 'What is press release distribution and how can it help my brand?', 'answer' => 'It is the distribution of a company announcement or other news to media outlets or online publications. It may support awareness and communications, but coverage and business outcomes are not guaranteed.'],
                    ['question' => 'How much does press release distribution cost?', 'answer' => 'Pricing depends on the package and its stated network and services. Review current package details and terms before ordering.'],
                    ['question' => 'Will my press release receive backlinks?', 'answer' => 'Links depend on the publisher and package. Confirm availability, link attributes, and disclosure requirements before ordering; backlinks and dofollow links are not guaranteed.'],
                    ['question' => 'Do you offer crypto distribution and Indian media coverage?', 'answer' => 'Package availability and geographic or industry coverage can change. Review the current package details to confirm whether the coverage you need is offered.'],
                    ['question' => 'How long does distribution take?', 'answer' => 'Timing depends on the selected package, editorial review, and publisher schedules. Check its stated turnaround and follow order updates.'],
                    ['question' => 'What if my press release is not published?', 'answer' => 'Next steps depend on the package terms and the reason publication did not occur. Review the applicable cancellation, replacement, or refund terms for your order.'],
                    ['question' => 'What should a press release include?', 'answer' => 'Provide a clear headline, accurate announcement details, relevant dates and contact information, and supporting facts. Follow the selected service’s content and editorial requirements.'],
                    ['question' => 'How is distribution different from guest posting?', 'answer' => 'Distribution shares a news announcement through a media or syndication network. Guest posting is a contributed article prepared for a specific publication and its readers.'],
                ],
                'ctaTitle' => 'Compare press release distribution packages',
                'ctaText' => 'Review available networks, coverage, pricing, and order terms, or contact our team with questions about a package.',
                'primaryLabel' => 'Create an Account', 'primaryRoute' => 'register',
                'secondaryLabel' => 'Contact Us', 'secondaryRoute' => 'contact-us',
            ],
            'seo-service' => [
                'title' => 'SEO Service', 'intro' => 'Done-for-you SEO from the team behind the marketplace — technical audits, on-page optimisation, content strategy and link building, planned around real data and reported every month. Start with a free audit of your website.', 'eyebrow' => 'SEO Services', 'featuresTitle' => 'What our SEO service covers',
                'features' => [
                    ['title' => 'Technical SEO audit', 'body' => 'A full crawl of your website — indexation, speed, Core Web Vitals, broken links, duplicate content, schema and site structure — with a prioritised fix list.'],
                    ['title' => 'On-page optimisation', 'body' => 'Titles, meta descriptions, headings, internal linking and content structure aligned to the keywords your customers actually search for.'],
                    ['title' => 'Content & keyword strategy', 'body' => 'Keyword research and a content plan built on search demand in your niche — what to publish, what to update, and what to stop wasting time on.'],
                    ['title' => 'Link building', 'body' => 'Guest posts and PR placements from our own verified marketplace — the same 10,000+ websites, with metrics you can check yourself before anything goes live.'],
                ],
                'stepsTitle' => 'How it works', 'steps' => [
                    ['title' => 'Request & free audit', 'body' => 'Create your account and send an SEO request from your dashboard. We audit your website and share findings — free, no commitment.'],
                    ['title' => 'Strategy & plan', 'body' => 'You get a prioritised plan: technical fixes, on-page work, content topics and a link building target for the month, with a fixed quote.'],
                    ['title' => 'Execution', 'body' => 'Our team implements fixes and content, and places links through the marketplace — every placement visible in your dashboard.'],
                    ['title' => 'Monthly reporting', 'body' => 'A plain-English report every month: work completed, links live, keyword and traffic movement, and next month’s plan.'],
                ],
                'includesTitle' => "What's included", 'includes' => ['Full technical SEO audit with prioritised fix list', 'Keyword research for your niche and locations', 'Meta titles, descriptions and heading optimisation', 'Internal linking structure improvements', 'Content plan — new pages and updates to existing ones', 'Guest post & PR link building from verified websites', 'Schema markup recommendations and setup', 'Monthly performance report with next steps'],
                'faqs' => [
                    ['question' => 'How do I start with the SEO service?', 'answer' => 'Create an account and request a free website audit from the dashboard.'],
                    ['question' => 'How much does the SEO service cost?', 'answer' => 'Pricing is confirmed in a fixed monthly quote after the free audit and strategy review.'],
                    ['question' => 'Does the service include link building?', 'answer' => 'Yes. Guest post and PR link building can be included in the monthly SEO plan.'],
                    ['question' => 'How soon will I see results?', 'answer' => 'SEO results vary by market and competition. Monthly reporting shows completed work and measured movement.'],
                    ['question' => 'Can I buy only link building?', 'answer' => 'Yes. Browse the marketplace directly for guest posts and PR placements.'],
                ],
                'ctaTitle' => 'Start with a free SEO audit', 'ctaText' => 'Send your website and get a prioritised list of what is holding it back — free, with a fixed quote if you want us to fix it.', 'primaryLabel' => 'Request a Free SEO Audit', 'primaryRoute' => 'register', 'secondaryLabel' => 'Talk to Us', 'secondaryRoute' => 'contact-us',
            ],
            'app-development' => [
                'title' => 'App Development Service', 'intro' => 'Have an app idea — or an app that needs rebuilding? Our development team builds iOS, Android and web applications end to end: design, development, launch and support, with a fixed quote before any work begins.', 'eyebrow' => 'App Development', 'featuresTitle' => 'What we build',
                'features' => [
                    ['title' => 'iOS apps', 'body' => "Native-quality iPhone and iPad apps, built to Apple's guidelines and submitted to the App Store for you."],
                    ['title' => 'Android apps', 'body' => 'Android apps that run smoothly across devices, published on Google Play with store listing support.'],
                    ['title' => 'Web apps & dashboards', 'body' => 'Customer portals, admin dashboards and SaaS-style web applications that pair with your mobile app.'],
                    ['title' => 'UI/UX & maintenance', 'body' => 'Interface design, redesigns of existing apps, and ongoing maintenance — updates, fixes and new features after launch.'],
                ],
                'stepsTitle' => 'How it works', 'steps' => [
                    ['title' => 'Request & discovery', 'body' => 'Send an App Development request from your dashboard with your idea, features and references.'],
                    ['title' => 'Proposal & fixed quote', 'body' => 'You receive a written proposal — scope, screens, timeline and a fixed price.'],
                    ['title' => 'Design & build', 'body' => 'Designs first for approval, then development in milestones you can review.'],
                    ['title' => 'Launch & support', 'body' => 'We publish your app to the stores and stay on for updates, fixes and the next version.'],
                ],
                'includesTitle' => "What's included", 'includes' => ['Free discovery call and written proposal', 'UI/UX design for every screen', 'iOS, Android and web development under one roof', 'Admin panel and backend management', 'Testing across real devices', 'App Store and Google Play submission', 'Source code handed over to you', 'Post-launch maintenance and feature updates'],
                'faqs' => [
                    ['question' => 'How do I start an app project?', 'answer' => 'Submit a development request from your account and schedule the free discovery call.'],
                    ['question' => 'How much does an app cost?', 'answer' => 'Cost depends on scope. You receive a fixed written quote before development starts.'],
                    ['question' => 'How long does development take?', 'answer' => 'The proposal includes a delivery timeline based on the approved scope and milestones.'],
                    ['question' => 'Can you improve or redesign my existing app?', 'answer' => 'Yes. We offer redesign, maintenance and feature development for existing applications.'],
                    ['question' => 'Do I own the app and its code?', 'answer' => 'Yes. The source code, accounts and approved deliverables are handed over to you.'],
                ],
                'ctaTitle' => 'Have an app to build?', 'ctaText' => 'Tell us the idea from your dashboard — the discovery call and proposal are free, and the quote is fixed before work begins.', 'primaryLabel' => 'Request App Development', 'primaryRoute' => 'register', 'secondaryLabel' => 'Talk to Us First', 'secondaryRoute' => 'contact-us',
            ],
            'content-writing' => [
                'title' => 'Content Writing Service', 'intro' => 'Articles that publishers accept and readers finish — guest post articles, blog content, PR articles and website copy, written to each publication editorial guidelines and delivered ready to order with.', 'eyebrow' => 'Content Writing', 'featuresTitle' => 'What we write',
                'features' => [
                    ['title' => 'Guest post articles', 'body' => "Articles written for the exact website you're ordering on — matched to its niche, tone and editorial rules, with your link placed naturally."],
                    ['title' => 'PR articles & press releases', 'body' => 'News-style articles and press releases in the format publications expect, ready for PR Websites and PR Packages.'],
                    ['title' => 'Blog content', 'body' => "Blog posts for your own website — researched, structured for search, and written in your brand's voice."],
                    ['title' => 'Website copy', 'body' => 'Landing pages, service pages and product descriptions that turn the traffic your links bring into customers.'],
                ],
                'stepsTitle' => 'How it works', 'steps' => [
                    ['title' => 'Send a request', 'body' => 'Tell us the content type, topic, target website, word count and target keywords.'],
                    ['title' => 'Quote & brief', 'body' => 'We confirm the price and delivery time before writing starts — no surprises.'],
                    ['title' => 'Writing & checks', 'body' => 'Your content is written, edited and checked — originality, readability and publication guidelines.'],
                    ['title' => 'Delivery', 'body' => 'You receive a ready-to-use Word file — upload it straight into your guest post or PR order.'],
                ],
                'includesTitle' => 'Every piece includes', 'includes' => ["Written to the target publication's editorial guidelines", '100% original — plagiarism-checked before delivery', 'Your links placed naturally inside the content', 'Headline, structure and formatting ready to publish', 'SEO-aware writing around your target keywords', 'One revision round included with every piece', 'Delivered as a Word file, ready for your order', 'Any niche — including gaming, Crypto, CBD and Forex'],
                'faqs' => [
                    ['question' => 'How do I order content writing?', 'answer' => 'Submit a content writing request from your account with the topic and requirements.'],
                    ['question' => 'How much does content writing cost?', 'answer' => 'Price and delivery time are confirmed before writing starts.'],
                    ['question' => 'Can you write for a specific website I am ordering on?', 'answer' => 'Yes. Share the target website and we match the niche and editorial style.'],
                    ['question' => 'What if I need changes?', 'answer' => 'One revision round is included with every completed piece.'],
                    ['question' => 'Do you write in specialised niches?', 'answer' => 'Yes. We support general and specialist niches, including gaming, Crypto, CBD and Forex.'],
                ],
                'ctaTitle' => 'Need content that gets accepted?', 'ctaText' => 'Send your brief from your dashboard — price and delivery time confirmed before we write a word.', 'primaryLabel' => 'Request Content Writing', 'primaryRoute' => 'register', 'secondaryLabel' => 'Browse the Marketplace', 'secondaryRoute' => 'link-marketplace',
            ],
        ];

        if (isset($servicePages[$serviceSlug])) {
            return view('public.service', array_merge($servicePages[$serviceSlug], ['slug' => $serviceSlug]));
        }

        $page = $pages[$serviceSlug] ?? abort(404);

        return view('public.page', [
            'slug' => $request->route('page'),
            ...$page,
        ]);
    }
}
