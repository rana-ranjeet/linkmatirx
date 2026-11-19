<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_buyer_can_switch_to_publisher_and_keep_their_profile_data(): void
    {
        $user = User::factory()->create(['role' => UserRole::Advertiser]);
        $user->advertiserProfile()->create([
            'company_name' => 'Example Brand',
            'business_type' => 'brand',
            'country_code' => 'US',
            'phone' => '555-0100',
            'currency' => 'USD',
        ]);

        $this->actingAs($user)
            ->post(route('profile.switch-role'))
            ->assertRedirect(route('publisher.dashboard'))
            ->assertSessionHas('status', 'Account switched to publisher mode.');

        $this->assertSame(UserRole::Publisher, $user->fresh()->role);
        $this->assertDatabaseHas('advertiser_profiles', [
            'user_id' => $user->id,
            'company_name' => 'Example Brand',
        ]);
        $this->assertDatabaseHas('publisher_profiles', [
            'user_id' => $user->id,
            'business_name' => 'Example Brand',
            'business_type' => 'brand',
            'country_code' => 'US',
            'phone' => '555-0100',
            'currency' => 'USD',
        ]);
    }

    public function test_publisher_can_switch_to_buyer_without_losing_websites_or_profile_data(): void
    {
        $user = User::factory()->create(['role' => UserRole::Publisher]);
        $user->publisherProfile()->create([
            'business_name' => 'Example Publisher',
            'business_type' => 'publisher',
            'country_code' => 'CA',
            'phone' => '555-0101',
            'currency' => 'CAD',
        ]);

        $this->actingAs($user)
            ->post(route('profile.switch-role'))
            ->assertRedirect(route('advertiser.dashboard'))
            ->assertSessionHas('status', 'Account switched to buyer mode.');

        $this->assertSame(UserRole::Advertiser, $user->fresh()->role);
        $this->assertDatabaseHas('publisher_profiles', [
            'user_id' => $user->id,
            'business_name' => 'Example Publisher',
        ]);
        $this->assertDatabaseHas('advertiser_profiles', [
            'user_id' => $user->id,
            'company_name' => 'Example Publisher',
            'business_type' => 'publisher',
            'country_code' => 'CA',
            'phone' => '555-0101',
            'currency' => 'CAD',
        ]);
    }

    public function test_other_roles_cannot_switch_account_type(): void
    {
        $user = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($user)
            ->post(route('profile.switch-role'))
            ->assertForbidden();

        $this->assertSame(UserRole::Admin, $user->fresh()->role);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
