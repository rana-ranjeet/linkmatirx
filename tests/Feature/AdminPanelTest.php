<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\User;
use App\Models\Website;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_dashboard_shows_real_marketplace_counts_and_unavailable_financial_totals(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        User::factory()->create(['role' => UserRole::Advertiser]);
        Website::create([
            'publisher_id' => $publisher->id,
            'domain' => 'waiting.example',
            'guest_post_price_cents' => 15000,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Admin dashboard')
            ->assertSee('Admin workspace')
            ->assertSee('Website reviews')
            ->assertSee('Administration tools')
            ->assertSee('3', false)
            ->assertSee('waiting.example')
            ->assertSee('Not available')
            ->assertSee(route('admin.users.index'), false);
    }

    public function test_admin_can_search_users_and_change_a_non_admin_role_with_audit_record(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $user = User::factory()->create([
            'name' => 'Publisher Candidate',
            'email' => 'candidate@example.com',
            'role' => UserRole::Advertiser,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['q' => 'candidate']))
            ->assertOk()
            ->assertSee('candidate@example.com')
            ->assertSee('Publisher Candidate');

        $this->patch(route('admin.users.update', $user), [
            'action' => 'change_role',
            'role' => 'publisher',
            'reason' => 'User requested publisher access.',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'role' => UserRole::Publisher->value,
        ]);
        $this->assertDatabaseHas('admin_audit_logs', [
            'actor_id' => $admin->id,
            'target_user_id' => $user->id,
            'action' => 'change_role',
            'reason' => 'User requested publisher access.',
        ]);
    }

    public function test_admin_can_view_a_users_profile_activity_and_live_website_count(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $publisher = User::factory()->create([
            'name' => 'Detailed Publisher',
            'role' => UserRole::Publisher,
        ]);
        $buyer = User::factory()->create(['role' => UserRole::Advertiser]);
        $publisher->publisherProfile()->create([
            'business_name' => 'Publisher Business',
            'payout_bank_name' => 'Private Bank',
            'payout_account_number' => '1234567890',
        ]);

        $liveWebsite = Website::create([
            'publisher_id' => $publisher->id,
            'domain' => 'live.example',
            'status' => 'approved',
            'verification_status' => 'verified',
            'verified_at' => now(),
            'guest_post_price_cents' => 15000,
        ]);
        Website::create([
            'publisher_id' => $publisher->id,
            'domain' => 'pending.example',
            'status' => 'pending',
        ]);

        $order = Order::create([
            'advertiser_id' => $buyer->id,
            'publisher_id' => $publisher->id,
            'website_id' => $liveWebsite->id,
            'service' => 'guest_post',
            'amount_cents' => 15000,
            'currency' => 'USD',
            'status' => 'paid',
        ]);
        OrderMessage::create([
            'order_id' => $order->id,
            'sender_id' => $buyer->id,
            'recipient_id' => $publisher->id,
            'body' => 'Please share the publishing schedule.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users.show', $publisher))
            ->assertOk()
            ->assertSee('Detailed Publisher')
            ->assertSee('Publisher Business')
            ->assertSee('Live websites')
            ->assertSee('live.example')
            ->assertSee('pending.example')
            ->assertSee('Recent order messages')
            ->assertSee('Please share the publishing schedule.')
            ->assertSee('Configured (account details hidden)')
            ->assertDontSee('1234567890')
            ->assertDontSee('Private Bank');
    }

    public function test_admin_can_create_publisher_or_advertiser_accounts_and_audit_the_creation(): void
    {
        Event::fake([Registered::class]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'New Publisher',
                'email' => 'new-publisher@example.com',
                'role' => 'publisher',
                'password' => 'A-Strong-Password-123!',
                'password_confirmation' => 'A-Strong-Password-123!',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasNoErrors();

        $user = User::where('email', 'new-publisher@example.com')->firstOrFail();
        $this->assertSame(UserRole::Publisher, $user->role);
        $this->assertFalse($user->hasVerifiedEmail());
        Event::assertDispatched(Registered::class, fn (Registered $event) => $event->user->is($user));
        $this->assertDatabaseHas('admin_audit_logs', [
            'actor_id' => $admin->id,
            'target_user_id' => $user->id,
            'action' => 'add_user',
        ]);
    }

    public function test_admin_cannot_create_a_privileged_account_from_user_management(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->from(route('admin.users.index'))
            ->post(route('admin.users.store'), [
                'name' => 'Another Admin',
                'email' => 'another-admin@example.com',
                'role' => 'super_admin',
                'password' => 'A-Strong-Password-123!',
                'password_confirmation' => 'A-Strong-Password-123!',
            ])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseMissing('users', ['email' => 'another-admin@example.com']);
    }

    public function test_admin_can_delete_a_publisher_and_audit_the_deletion(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $website = Website::create([
            'publisher_id' => $publisher->id,
            'domain' => 'publisher-to-delete.example',
            'guest_post_price_cents' => 10000,
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $publisher), ['reason' => 'Duplicate account requested for removal.'])
            ->assertRedirect(route('admin.users.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseMissing('users', ['id' => $publisher->id]);
        $this->assertDatabaseMissing('websites', ['id' => $website->id]);
        $this->assertDatabaseHas('admin_audit_logs', [
            'actor_id' => $admin->id,
            'target_user_id' => null,
            'action' => 'delete_user',
            'reason' => 'Duplicate account requested for removal.',
        ]);
    }

    public function test_admin_cannot_delete_own_administrator_or_content_team_accounts(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $otherAdmin = User::factory()->create(['role' => UserRole::SuperAdmin]);
        $writer = User::factory()->create(['role' => UserRole::ContentWriter]);

        foreach ([$admin, $otherAdmin, $writer] as $protectedUser) {
            $this->actingAs($admin)
                ->from(route('admin.users.index'))
                ->delete(route('admin.users.destroy', $protectedUser), ['reason' => 'Test deletion guard.'])
                ->assertRedirect(route('admin.users.index'))
                ->assertSessionHasErrors('reason');
        }

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id]);
        $this->assertDatabaseHas('users', ['id' => $writer->id]);
        $this->assertDatabaseCount('admin_audit_logs', 0);
    }

    public function test_admin_can_suspend_and_reactivate_non_admin_accounts_with_reasons(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $user = User::factory()->create(['role' => UserRole::Publisher]);

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), [
                'action' => 'suspend',
                'reason' => 'Repeated policy violations.',
            ])->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_suspended' => true]);

        $this->patch(route('admin.users.update', $user), [
            'action' => 'reactivate',
            'reason' => 'Issue resolved after review.',
        ])->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('users', ['id' => $user->id, 'is_suspended' => false]);
        $this->assertDatabaseCount('admin_audit_logs', 2);
    }

    public function test_admin_cannot_change_own_or_another_admin_account_through_user_management(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $otherAdmin = User::factory()->create(['role' => UserRole::Admin]);

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $admin), [
                'action' => 'suspend',
                'reason' => 'Test self-protection.',
            ])->assertSessionHasErrors('action');

        $this->patch(route('admin.users.update', $otherAdmin), [
            'action' => 'suspend',
            'reason' => 'Test admin protection.',
        ])->assertSessionHasErrors('action');

        $this->assertDatabaseCount('admin_audit_logs', 0);
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'is_suspended' => false]);
        $this->assertDatabaseHas('users', ['id' => $otherAdmin->id, 'is_suspended' => false]);
    }

    public function test_non_admins_cannot_access_user_management(): void
    {
        $advertiser = User::factory()->create(['role' => UserRole::Advertiser]);

        $this->actingAs($advertiser)
            ->get(route('admin.users.index'))
            ->assertForbidden();
    }

    public function test_non_admins_cannot_view_user_details(): void
    {
        $advertiser = User::factory()->create(['role' => UserRole::Advertiser]);
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);

        $this->actingAs($advertiser)
            ->get(route('admin.users.show', $publisher))
            ->assertForbidden();
    }

    public function test_admin_can_review_account_access_audit_history(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $user = User::factory()->create(['role' => UserRole::Advertiser]);

        $this->actingAs($admin)
            ->patch(route('admin.users.update', $user), [
                'action' => 'suspend',
                'reason' => 'Audit history test reason.',
            ]);

        $this->get(route('admin.audit.index', ['action' => 'suspend']))
            ->assertOk()
            ->assertSee('Administrator audit log')
            ->assertSee('Audit history test reason.')
            ->assertSee($admin->email)
            ->assertSee($user->email);
    }
}
