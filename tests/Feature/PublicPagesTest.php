<?php

namespace Tests\Feature;

use App\Models\ContactInquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_navigation_pages_render(): void
    {
        foreach ([
            'services' => 'Publishing services, in one place',
            'how-it-works' => 'A clear path from discovery to delivery',
            'pricing' => 'Compare prices set by publishers',
            'about' => 'About Us – LinkMetrics',
            'faqs' => 'A few things to know',
            'blog.index' => 'Ideas for better publisher partnerships',
            'privacy' => 'Privacy Policy',
            'disclaimer' => 'Disclaimer',
            'terms' => 'Terms of service',
            'refund-policy' => 'Refund policy',
            'cookie-policy' => 'Cookie notice',
        ] as $route => $heading) {
            $this->get($this->localRouteUrl($route))
                ->assertOk()
                ->assertSee($heading);
        }
    }

    public function test_guest_post_service_describes_current_marketplace_options_without_guarantees(): void
    {
        $this->get($this->localRouteUrl('guest-post-service'))
            ->assertOk()
            ->assertSee('Guest Posting Sites – Find Relevant Guest Post Websites')
            ->assertSee('Browse by niche')
            ->assertSee('Are free guest posting sites available?')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('no placement guarantees rankings, traffic, or sales')
            ->assertDontSee('10,000+')
            ->assertDontSee('100% protected service process');
    }

    public function test_niche_edits_page_explains_link_insertion_workflow_without_guarantees(): void
    {
        $this->get($this->localRouteUrl('niche-edits'))
            ->assertOk()
            ->assertSee('Niche Edits – Contextual Link Insertion Opportunities')
            ->assertSee('Submit the existing article URL')
            ->assertSee('What information do I need to submit?')
            ->assertSee('dofollow links are not guaranteed')
            ->assertSee('does not guarantee rankings, traffic, or lasting placement')
            ->assertSee(route('link-marketplace'), false);
    }

    public function test_niche_edits_service_is_linked_from_the_industries_dropdown(): void
    {
        $this->get($this->localRouteUrl('home'))
            ->assertOk()
            ->assertSee(route('niche-edits'), false)
            ->assertSee('Link insertion service');
    }

    public function test_pr_package_page_explains_press_release_distribution_without_guarantees(): void
    {
        $this->get($this->localRouteUrl('pr-package'))
            ->assertOk()
            ->assertSee('Press Release Distribution Services – Reach Relevant Media with LinkMetrics')
            ->assertSee('What is press release distribution?')
            ->assertSee('Press release distribution in India')
            ->assertSee('Best practices for effective distribution')
            ->assertSee('Press release distribution vs. guest posting')
            ->assertSee('backlinks and dofollow links are not guaranteed')
            ->assertSee('What if my press release is not published?');
    }

    public function test_about_page_displays_requested_sections_and_industry_links(): void
    {
        $this->get($this->localRouteUrl('about-us'))
            ->assertOk()
            ->assertSee('Why LinkMetrics Was Created')
            ->assertSee('What LinkMetrics Does')
            ->assertSee('Niche-Focused Guest Posting Across Multiple Industries')
            ->assertSee('Meet the LinkMetrics experts')
            ->assertSee(route('industries.finance'), false)
            ->assertSee(route('industries.home-family'), false)
            ->assertSee('do not guarantee higher search rankings');
    }

    public function test_privacy_page_shows_policy_sections_and_contact_details(): void
    {
        $this->get($this->localRouteUrl('privacy'))
            ->assertOk()
            ->assertSee('Information we collect')
            ->assertSee('Job applicants')
            ->assertSee('Your privacy choices and rights')
            ->assertSee('support@LinkMetrics.co')
            ->assertSee('support@LinkMetrics.io')
            ->assertSee('Last updated: November 30, 2026');
    }

    public function test_disclaimer_page_shows_all_disclaimer_sections(): void
    {
        $this->get($this->localRouteUrl('disclaimer'))
            ->assertOk()
            ->assertSee('Last Updated: 30 July 2025')
            ->assertSee('SEO Metrics &amp; Publisher Listings')
            ->assertSee('No Guarantees of SEO Results')
            ->assertSee('Limitation of Liability')
            ->assertSee('support@linkmetrics.io')
            ->assertSee('0000000000');
    }

    public function test_contact_inquiry_is_validated_and_saved(): void
    {
        $this->get($this->localRouteUrl('contact'))
            ->assertOk()
            ->assertSee('How can we help?');

        $this->post($this->localRouteUrl('contact.store'), [
            'name' => 'Jamie Example',
            'email' => 'jamie@example.test',
            'subject' => 'Publisher listing question',
            'message' => 'Can you explain the listing review process?',
        ])->assertRedirect(route('contact'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('contact_inquiries', [
            'name' => 'Jamie Example',
            'email' => 'jamie@example.test',
            'subject' => 'Publisher listing question',
            'status' => 'open',
        ]);
    }

    public function test_contact_inquiry_rejects_invalid_email_and_missing_subject(): void
    {
        $this->post($this->localRouteUrl('contact.store'), [
            'name' => 'Jamie Example',
            'email' => 'not-an-email',
            'subject' => '',
            'message' => 'A message.',
        ])->assertSessionHasErrors(['email', 'subject']);

        $this->assertSame(0, ContactInquiry::count());
    }

    private function localRouteUrl(string $name): string
    {
        return 'http://localhost'.route($name, [], false);
    }
}
