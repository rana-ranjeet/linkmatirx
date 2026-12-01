<?php

namespace App\Notifications;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderPaymentNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Order $order,
        private readonly string $message,
    ) {}

    public function via(object $notifiable): array
    {
        return $notifiable->email_order_messages ? ['database', 'mail'] : ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'order_id' => $this->order->id,
            'message' => $this->message,
            'transaction_id' => $this->order->transaction_id,
        ];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $route = $notifiable->role === UserRole::Publisher
            ? 'publisher.orders.show'
            : 'advertiser.orders.show';

        return (new MailMessage)
            ->subject('Payment update for order #'.$this->order->id)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->message)
            ->action('View order', route($route, $this->order));
    }
}
