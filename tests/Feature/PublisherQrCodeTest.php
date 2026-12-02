<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\PublisherQrCode;
use App\Models\User;
use App\Models\Website;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublisherQrCodeTest extends TestCase
{
    use RefreshDatabase;

    public function test_publisher_can_upload_replace_and_remove_their_private_qr_code(): void
    {
        Storage::fake('local');
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);

        $this->actingAs($publisher)
            ->get(route('publisher.dashboard', absolute: false))
            ->assertOk()
            ->assertSee('My Custom QR Code')
            ->assertSee('Upload QR code');

        $this->post(route('publisher.qr-code.store', absolute: false), [
            'qr_code' => UploadedFile::fake()->createWithContent('first.png', $this->pngBytes()),
        ])->assertRedirect(route('publisher.dashboard'))
            ->assertSessionHasNoErrors();

        $qrCode = PublisherQrCode::where('publisher_id', $publisher->id)->firstOrFail();
        $firstPath = $qrCode->image_path;
        Storage::disk('local')->assertExists($firstPath);
        $this->assertSame('pending', $qrCode->status);
        $this->actingAs($publisher)
            ->get(route('publisher.qr-code.image', absolute: false))
            ->assertOk();

        $qrCode->update(['status' => 'approved']);
        $this->post(route('publisher.qr-code.store', absolute: false), [
            'qr_code' => UploadedFile::fake()->createWithContent('replacement.webp', $this->pngBytes()),
        ])->assertSessionHasNoErrors();

        $qrCode->refresh();
        $this->assertNotSame($firstPath, $qrCode->image_path);
        Storage::disk('local')->assertMissing($firstPath);
        Storage::disk('local')->assertExists($qrCode->image_path);
        $this->assertSame('pending', $qrCode->status);
        $this->assertSame(1, PublisherQrCode::where('publisher_id', $publisher->id)->count());

        $this->delete(route('publisher.qr-code.destroy', absolute: false))
            ->assertRedirect(route('publisher.dashboard'));
        Storage::disk('local')->assertMissing($qrCode->image_path);
        $this->assertDatabaseMissing('publisher_qr_codes', ['publisher_id' => $publisher->id]);
    }

    public function test_publisher_uploads_are_validated_and_qr_management_is_scoped_to_the_owner(): void
    {
        Storage::fake('local');
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $otherPublisher = User::factory()->create(['role' => UserRole::Publisher]);
        $otherQrCode = PublisherQrCode::create([
            'publisher_id' => $otherPublisher->id,
            'image_path' => 'publisher-qr-codes/other.png',
            'status' => 'approved',
            'is_active' => true,
        ]);
        Storage::disk('local')->put($otherQrCode->image_path, 'image-content');

        $this->actingAs($publisher)
            ->from(route('publisher.dashboard', absolute: false))
            ->post(route('publisher.qr-code.store', absolute: false), [
                'qr_code' => UploadedFile::fake()->create('not-an-image.svg', 5, 'image/svg+xml'),
            ])
            ->assertSessionHasErrors('qr_code');

        $this->post(route('publisher.qr-code.store', absolute: false), [
            'qr_code' => UploadedFile::fake()->createWithContent(
                'too-large.png',
                $this->pngBytes().str_repeat("\0", 2 * 1024 * 1024),
            ),
        ])->assertSessionHasErrors('qr_code');

        $this->get(route('publisher.qr-code.image', absolute: false))->assertNotFound();
        $this->assertDatabaseHas('publisher_qr_codes', ['id' => $otherQrCode->id, 'publisher_id' => $otherPublisher->id]);
    }

    public function test_admin_moderation_controls_buyer_visibility_on_website_and_order_details(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $buyer = User::factory()->create(['role' => UserRole::Advertiser]);
        $publisher = User::factory()->create(['role' => UserRole::Publisher, 'name' => 'QR Publisher']);
        $otherPublisher = User::factory()->create(['role' => UserRole::Publisher, 'name' => 'Other Publisher']);
        $website = Website::create([
            'publisher_id' => $publisher->id,
            'domain' => 'qr-visibility.example',
            'status' => 'approved',
            'is_active' => true,
            'verification_status' => 'verified',
            'verified_at' => now(),
            'guest_post_enabled' => true,
            'guest_post_price_cents' => 10000,
        ]);
        $qrCode = PublisherQrCode::create([
            'publisher_id' => $publisher->id,
            'image_path' => 'publisher-qr-codes/publisher.png',
            'status' => 'pending',
            'is_active' => true,
        ]);
        $otherQrCode = PublisherQrCode::create([
            'publisher_id' => $otherPublisher->id,
            'image_path' => 'publisher-qr-codes/other.png',
            'status' => 'approved',
            'is_active' => true,
        ]);
        Storage::disk('local')->put($qrCode->image_path, 'publisher-qr');
        Storage::disk('local')->put($otherQrCode->image_path, 'other-qr');

        $this->get(route('marketplace.show', $website, absolute: false))
            ->assertOk()
            ->assertSee('QR code not available.')
            ->assertDontSee(route('publisher-qr-codes.image', $otherQrCode, absolute: false));
        $this->get(route('publisher-qr-codes.image', $qrCode, absolute: false))->assertNotFound();

        $this->actingAs($admin)
            ->get(route('admin.publisher-qr-codes.index', absolute: false))
            ->assertOk()
            ->assertSee('QR Publisher')
            ->assertSee('Approve and enable');
        $this->patch(route('admin.publisher-qr-codes.update', $qrCode, absolute: false), ['action' => 'approve'])
            ->assertRedirect(route('admin.publisher-qr-codes.index'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('publisher_qr_codes', [
            'id' => $qrCode->id,
            'status' => 'approved',
            'is_active' => true,
            'reviewed_by' => $admin->id,
        ]);

        $marketplaceResponse = $this->actingAs($buyer)
            ->get(route('marketplace.show', $website, absolute: false))
            ->assertOk()
            ->assertSee('QR Publisher')
            ->assertSee('Continue to secure checkout')
            ->assertSee(route('publisher-qr-codes.image', ['publisherQrCode' => $qrCode, 'download' => 1], absolute: false));
        $marketplaceHtml = $marketplaceResponse->getContent();
        $this->assertLessThan(
            strpos($marketplaceHtml, 'Continue to secure checkout'),
            strpos($marketplaceHtml, 'Download QR Code'),
        );
        $this->get(route('publisher-qr-codes.image', $qrCode, absolute: false))->assertOk();
        $download = $this->get(route('publisher-qr-codes.image', [
            'publisherQrCode' => $qrCode,
            'download' => 1,
        ], absolute: false))->assertOk();
        $this->assertStringContainsString('attachment', $download->headers->get('content-disposition'));

        $order = Order::create([
            'advertiser_id' => $buyer->id,
            'publisher_id' => $publisher->id,
            'website_id' => $website->id,
            'service' => 'guest_post',
            'amount_cents' => 10000,
            'currency' => 'USD',
            'status' => 'paid',
        ]);
        $this->actingAs($buyer)
            ->get(route('advertiser.orders.show', $order, absolute: false))
            ->assertOk()
            ->assertSee('QR Publisher')
            ->assertSee(route('publisher-qr-codes.image', $qrCode, absolute: false));

        $this->actingAs($admin)
            ->patch(route('admin.publisher-qr-codes.update', $qrCode, absolute: false), ['action' => 'disable'])
            ->assertSessionHasNoErrors();
        $this->get(route('publisher-qr-codes.image', $qrCode, absolute: false))->assertNotFound();
        $this->get(route('marketplace.show', $website, absolute: false))
            ->assertOk()
            ->assertSee('QR code not available.');

        $this->patch(route('admin.publisher-qr-codes.update', $qrCode, absolute: false), [
            'action' => 'reject',
            'moderation_note' => 'Image does not meet the requirements.',
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('publisher_qr_codes', [
            'id' => $qrCode->id,
            'status' => 'rejected',
            'is_active' => false,
            'moderation_note' => 'Image does not meet the requirements.',
        ]);
    }

    private function pngBytes(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC');
    }
}
