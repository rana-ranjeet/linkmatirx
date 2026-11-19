<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\OrderMessage;
use App\Models\User;
use App\Models\Website;
use App\Notifications\OrderMessageNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderMessagingTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_and_assigned_publisher_can_exchange_order_messages_and_read_receipts(): void
    {
        Notification::fake();
        [$buyer, $publisher, $order] = $this->makeOrder();

        $this->actingAs($buyer)
            ->get(route('advertiser.orders.show', $order, false))
            ->assertOk()
            ->assertSee('Order conversation');

        $this->actingAs($buyer)
            ->postJson(route('orders.messages.store', $order, false), ['body' => 'Please use this article brief.'])
            ->assertCreated()
            ->assertJsonPath('message.body', 'Please use this article brief.')
            ->assertJsonPath('message.is_mine', true);

        $message = OrderMessage::firstOrFail();
        $this->assertSame($publisher->id, $message->recipient_id);
        $this->assertNull($message->read_at);
        Notification::assertSentTo($publisher, OrderMessageNotification::class);

        $this->actingAs($publisher)
            ->getJson(route('orders.messages.list', $order, false))
            ->assertOk()
            ->assertJsonPath('messages.0.body', 'Please use this article brief.')
            ->assertJsonPath('messages.0.is_mine', false);

        $this->assertNotNull($message->fresh()->read_at);
    }

    public function test_only_order_participants_can_view_or_download_conversation_attachments(): void
    {
        Notification::fake();
        Storage::fake('local');
        [$buyer, $publisher, $order] = $this->makeOrder();
        $otherBuyer = User::factory()->create(['role' => UserRole::Advertiser]);

        $this->actingAs($buyer)
            ->postJson(route('orders.messages.store', $order, false), [
                'attachment' => UploadedFile::fake()->create('instructions.pdf', 10, 'application/pdf'),
            ])
            ->assertCreated();

        $message = OrderMessage::firstOrFail();
        Storage::disk('local')->assertExists($message->attachment_path);

        $this->actingAs($otherBuyer)
            ->get(route('advertiser.orders.show', $order, false))
            ->assertNotFound();

        $this->get(route('orders.messages.download', [$order, $message], false))
            ->assertNotFound();

        $this->actingAs($publisher)
            ->get(route('orders.messages.download', [$order, $message], false))
            ->assertOk();
    }

    public function test_closed_orders_are_read_only_and_non_participants_cannot_send_messages(): void
    {
        Notification::fake();
        [$buyer, $publisher, $order] = $this->makeOrder(['status' => 'completed']);

        $this->actingAs($buyer)
            ->postJson(route('orders.messages.store', $order, false), ['body' => 'A late message'])
            ->assertStatus(409);

        $this->assertDatabaseCount('order_messages', 0);

        $anotherPublisher = User::factory()->create(['role' => UserRole::Publisher]);
        $this->actingAs($anotherPublisher)
            ->postJson(route('orders.messages.store', $order, false), ['body' => 'Unauthorized'])
            ->assertNotFound();
    }

    public function test_message_notifications_are_visible_and_marked_read_when_opened(): void
    {
        [$buyer, $publisher, $order] = $this->makeOrder();
        $publisher->update(['email_order_messages' => false]);
        $message = $order->messages()->create([
            'sender_id' => $buyer->id,
            'recipient_id' => $publisher->id,
            'body' => 'The article outline is ready.',
        ]);
        $publisher->notify(new OrderMessageNotification($message));
        $notification = $publisher->notifications()->firstOrFail();

        $this->actingAs($publisher)
            ->get(route('publisher.orders.index', absolute: false))
            ->assertOk()
            ->assertSee('Recent message alerts')
            ->assertSee('The article outline is ready.');

        $this->post(route('order-messages.notifications.open', $notification->id, false))
            ->assertRedirect(route('publisher.orders.show', $order, absolute: false));
        $this->get(route('publisher.orders.show', $order, false))->assertOk();

        $this->assertNotNull($notification->fresh()->read_at);
        $this->assertNotNull($message->fresh()->read_at);
    }

    public function test_users_can_opt_out_of_order_message_emails_in_profile_settings(): void
    {
        $buyer = User::factory()->create(['role' => UserRole::Advertiser]);

        $this->actingAs($buyer)
            ->patch(route('profile.update', [], false), [
                'name' => $buyer->name,
                'email' => $buyer->email,
                'email_order_messages' => '0',
            ])
            ->assertSessionHasNoErrors();

        $this->assertFalse($buyer->fresh()->email_order_messages);
    }

    /**
     * @return array{User, User, Order}
     */
    private function makeOrder(array $attributes = []): array
    {
        $buyer = User::factory()->create(['role' => UserRole::Advertiser]);
        $publisher = User::factory()->create(['role' => UserRole::Publisher]);
        $website = Website::create([
            'publisher_id' => $publisher->id,
            'domain' => fake()->unique()->domainName(),
            'status' => 'approved',
            'verification_status' => 'verified',
            'verified_at' => now(),
        ]);
        $order = Order::create([
            'advertiser_id' => $buyer->id,
            'publisher_id' => $publisher->id,
            'website_id' => $website->id,
            'service' => 'guest_post',
            'amount_cents' => 10000,
            'currency' => 'USD',
            'status' => 'paid',
            ...$attributes,
        ]);

        return [$buyer, $publisher, $order];
    }
}
