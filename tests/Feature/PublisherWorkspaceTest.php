<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\ContactInquiry;
use App\Models\User;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublisherWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_publisher_can_update_their_publisher_profile(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);

        $this->actingAs($publisher)
            ->patch(route('profile.update'), [
                'name' => $publisher->name,
                'email' => $publisher->email,
                'business_name' => 'Northstar Publishing',
                'business_type' => 'publisher',
                'country_code' => 'in',
                'phone' => '+91 98765 43210',
                'currency' => 'INR',
                'number_of_sites' => 8,
                'do_follow_links' => 'both',
                'owns_sites' => 'yes',
                'already_selling_articles' => 'yes',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Your profile details were saved successfully.');

        $this->assertDatabaseHas('publisher_profiles', [
            'user_id' => $publisher->id,
            'business_name' => 'Northstar Publishing',
            'business_type' => 'publisher',
            'country_code' => 'IN',
            'phone' => '+91 98765 43210',
            'currency' => 'INR',
            'number_of_sites' => 8,
            'do_follow_links' => 'both',
            'owns_sites' => 'yes',
            'already_selling_articles' => 'yes',
        ]);

        $this->get(route('publisher.dashboard'))
            ->assertOk()
            ->assertSee('Account details')
            ->assertSee('Northstar Publishing')
            ->assertSee('IN')
            ->assertSee('+91 98765 43210')
            ->assertSee('Number of sites')
            ->assertSee('8');

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('value="Northstar Publishing"', false)
            ->assertSee('value="+91 98765 43210"', false)
            ->assertSee('value="8"', false);

        $this->post(route('logout'))->assertRedirect('/');
        $this->post(route('login'), [
            'email' => $publisher->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->get(route('publisher.dashboard'))
            ->assertOk()
            ->assertSee('Northstar Publishing')
            ->assertSee('+91 98765 43210');
    }

    public function test_publisher_can_save_bank_details_encrypted_and_only_sees_a_masked_account_number(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $publisher->publisherProfile()->create(['business_name' => 'Northstar Publishing']);
        $accountNumber = '123456789012';

        $this->actingAs($publisher)
            ->patch(route('profile.update'), [
                'name' => $publisher->name,
                'email' => $publisher->email,
                'payout_account_holder_name' => 'Northstar Publishing',
                'payout_bank_name' => 'Example Bank',
                'payout_account_number' => $accountNumber,
                'payout_account_number_confirmation' => $accountNumber,
                'payout_ifsc_code' => 'sbin0001234',
                'payout_account_type' => 'savings',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status', 'Your profile details were saved successfully.');

        $profile = $publisher->publisherProfile()->firstOrFail();
        $storedAccountNumber = DB::table('publisher_profiles')
            ->where('user_id', $publisher->id)
            ->value('payout_account_number');

        $this->assertNotSame($accountNumber, $storedAccountNumber);
        $this->assertSame($accountNumber, $profile->payout_account_number);
        $this->assertSame('SBIN0001234', $profile->payout_ifsc_code);

        $this->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Ending in 9012')
            ->assertSee('value="Northstar Publishing"', false)
            ->assertSee('value="Example Bank"', false)
            ->assertSee('value="SBIN0001234"', false)
            ->assertSee('value="savings"', false)
            ->assertDontSee($accountNumber);

        $this->actingAs($publisher)
            ->patch(route('profile.update'), [
                'name' => $publisher->name,
                'email' => $publisher->email,
                'business_name' => 'Northstar Publishing',
                'business_type' => 'publisher',
                'payout_account_holder_name' => 'Northstar Publishing',
                'payout_bank_name' => 'Example Bank',
                'payout_ifsc_code' => 'SBIN0001234',
                'payout_account_type' => 'savings',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame($accountNumber, $publisher->publisherProfile()->firstOrFail()->payout_account_number);
        $this->assertSame(1, $publisher->publisherProfile()->count());

        $this->actingAs($publisher)
            ->patch(route('profile.update'), [
                'name' => $publisher->name,
                'email' => $publisher->email,
                'payout_account_holder_name' => 'Northstar Publishing Updated',
                'payout_bank_name' => 'Updated Bank',
                'payout_account_number' => '123456789013',
                'payout_account_number_confirmation' => '123456789013',
                'payout_ifsc_code' => 'HDFC0001234',
                'payout_account_type' => 'current',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(1, $publisher->publisherProfile()->count());
        $this->assertSame('Northstar Publishing Updated', $publisher->publisherProfile()->firstOrFail()->payout_account_holder_name);
        $this->assertSame('Northstar Publishing', $publisher->publisherProfile()->firstOrFail()->business_name);
    }

    public function test_publisher_bank_details_must_be_complete_and_account_number_must_be_confirmed(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);

        $this->actingAs($publisher)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name' => $publisher->name,
                'email' => $publisher->email,
                'payout_account_holder_name' => 'Northstar Publishing',
                'payout_bank_name' => 'Example Bank',
                'payout_account_number' => '123456789012',
                'payout_account_number_confirmation' => '123456789013',
                'payout_ifsc_code' => 'invalid',
                'payout_account_type' => 'savings',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors(['payout_account_number_confirmation', 'payout_ifsc_code']);

        $this->assertDatabaseMissing('publisher_profiles', [
            'user_id' => $publisher->id,
        ]);
    }

    public function test_publisher_can_pause_and_resume_only_their_approved_website(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $website = Website::create([
            'publisher_id' => $publisher->id,
            'domain' => 'approved.example',
            'guest_post_price_cents' => 15000,
            'status' => 'approved',
            'verification_status' => 'verified',
            'verified_at' => now(),
        ]);

        $this->actingAs($publisher)
            ->patch(route('publisher.websites.availability', $website), ['is_active' => '0'])
            ->assertRedirect(route('publisher.websites.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('websites', ['id' => $website->id, 'is_active' => false]);
        $this->get(route('marketplace.index'))->assertDontSee('approved.example');

        $this->patch(route('publisher.websites.availability', $website), ['is_active' => '1'])
            ->assertRedirect(route('publisher.websites.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('websites', ['id' => $website->id, 'is_active' => true]);
        $this->get(route('marketplace.index'))->assertSee('approved.example');
    }

    public function test_publisher_cannot_pause_another_publishers_site_or_unreviewed_listing(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $otherPublisher = User::factory()->create(['role' => UserRole::Publisher]);
        $ownedPending = Website::create([
            'publisher_id' => $publisher->id,
            'domain' => 'pending.example',
            'guest_post_price_cents' => 15000,
            'status' => 'pending',
        ]);
        $othersApproved = Website::create([
            'publisher_id' => $otherPublisher->id,
            'domain' => 'others.example',
            'guest_post_price_cents' => 15000,
            'status' => 'approved',
        ]);

        $this->actingAs($publisher)
            ->patch(route('publisher.websites.availability', $othersApproved), ['is_active' => '0'])
            ->assertForbidden();

        $this->patch(route('publisher.websites.availability', $ownedPending), ['is_active' => '0'])
            ->assertSessionHasErrors('is_active');

        $this->assertDatabaseHas('websites', ['id' => $ownedPending->id, 'is_active' => true]);
        $this->assertDatabaseHas('websites', ['id' => $othersApproved->id, 'is_active' => true]);
    }

    public function test_unverified_approved_legacy_listings_cannot_be_made_available_without_an_override(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $website = Website::create([
            'publisher_id' => $publisher->id,
            'domain' => 'legacy-unverified.example',
            'guest_post_price_cents' => 15000,
            'status' => 'approved',
            'is_active' => false,
        ]);

        $this->actingAs($publisher)
            ->patch(route('publisher.websites.availability', $website), ['is_active' => '1'])
            ->assertSessionHasErrors('is_active');

        $this->assertDatabaseHas('websites', ['id' => $website->id, 'is_active' => false]);
    }

    public function test_publisher_can_submit_and_review_only_their_support_requests(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $otherPublisher = User::factory()->create(['role' => UserRole::Publisher]);
        ContactInquiry::create([
            'user_id' => $otherPublisher->id,
            'name' => $otherPublisher->name,
            'email' => $otherPublisher->email,
            'subject' => 'Other publisher request',
            'message' => 'This request is private.',
            'status' => 'open',
        ]);

        $this->actingAs($publisher)
            ->get(route('publisher.dashboard'))
            ->assertOk()
            ->assertSee('Publisher workspace')
            ->assertSee('Orders and earnings')
            ->assertSee('Bank details')
            ->assertSee(route('profile.edit').'#payout-details');

        $this->post(route('publisher.support.store'), [
            'subject' => 'Listing review question',
            'message' => 'Could you explain the requested changes?',
        ])->assertRedirect(route('publisher.support.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('contact_inquiries', [
            'user_id' => $publisher->id,
            'name' => $publisher->name,
            'email' => $publisher->email,
            'subject' => 'Listing review question',
            'status' => 'open',
        ]);

        $this->get(route('publisher.support.index'))
            ->assertOk()
            ->assertSee('Listing review question')
            ->assertDontSee('Other publisher request')
            ->assertDontSee('This request is private.');
    }
}
