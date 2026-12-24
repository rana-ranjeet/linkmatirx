<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\SeoProviderSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SeoProviderSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_credentials_are_encrypted_and_connection_response_never_discloses_them(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)
            ->put(route('admin.seo.settings.update'), [
                'ahrefs_api_key' => 'private-ahrefs-key',
                'moz_api_token' => 'private-moz-token',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame('private-ahrefs-key', SeoProviderSetting::current()->ahrefs_api_key);
        $this->assertNotSame('private-ahrefs-key', DB::table('seo_provider_settings')->value('ahrefs_api_key'));
        $this->get(route('admin.seo.settings.edit'))
            ->assertOk()
            ->assertDontSee('private-ahrefs-key')
            ->assertDontSee('private-moz-token');

        Http::fake(fn () => Http::response(['domain_rating' => 64], 200));
        $this->postJson(route('admin.seo.settings.test', 'ahrefs'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonMissing(['api_key' => 'private-ahrefs-key']);
    }

    public function test_non_admin_cannot_manage_provider_credentials(): void
    {
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);

        $this->actingAs($publisher)
            ->get(route('admin.seo.settings.edit'))
            ->assertForbidden();
    }
}
