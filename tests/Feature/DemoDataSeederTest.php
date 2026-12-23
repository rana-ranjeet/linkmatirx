<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DemoDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_seeder_creates_verified_role_accounts_and_marketplace_ready_inr_listings(): void
    {
        $previousPassword = getenv('DEMO_ACCOUNT_PASSWORD');
        putenv('DEMO_ACCOUNT_PASSWORD=local-demo-password-123');

        try {
            $this->seed(\Database\Seeders\DemoDataSeeder::class);
        } finally {
            putenv($previousPassword === false ? 'DEMO_ACCOUNT_PASSWORD' : 'DEMO_ACCOUNT_PASSWORD='.$previousPassword);
        }

        $this->assertDatabaseHas('users', [
            'email' => 'demo-admin@linkmetrics.test',
            'role' => UserRole::SuperAdmin->value,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'demo-publisher@linkmetrics.test',
            'role' => UserRole::Publisher->value,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'demo-seller@linkmetrics.test',
            'role' => UserRole::Advertiser->value,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'demo-seo-manager@linkmetrics.test',
            'role' => UserRole::SeoManager->value,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'demo-content-writer@linkmetrics.test',
            'role' => UserRole::ContentWriter->value,
        ]);

        $publisher = User::where('email', 'demo-publisher@linkmetrics.test')->firstOrFail();
        $this->assertTrue($publisher->hasVerifiedEmail());
        $this->assertTrue(Hash::check('local-demo-password-123', $publisher->password));
        $this->assertSame('INR', $publisher->publisherProfile->currency);

        $this->assertDatabaseCount('websites', 3);
        $this->assertDatabaseHas('websites', [
            'domain' => 'northstar-tech.test',
            'publisher_id' => $publisher->id,
            'status' => 'approved',
            'verification_status' => 'verified',
            'currency' => 'INR',
            'guest_post_enabled' => true,
            'guest_post_price_cents' => 18900,
            'link_insertion_enabled' => true,
            'link_insertion_price_cents' => 9500,
            'domain_rating' => null,
            'organic_traffic' => null,
        ]);
        $this->assertSame(3, Website::approved()->count());
    }
}
