<?php

namespace App\Notifications;

use App\Enums\UserRole;
use App\Models\OrderMessage;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderMessageNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly OrderMessage $message,
    ) {}

    public function via(object $notifiable): array
    {
        return $notifiable->email_order_messages ? ['database', 'mail'] : ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $order = $this->message->order;

        return [
            'order_id' => $order->id,
            'message_id' => $this->message->id,
            'sender_name' => $this->message->sender->name,
            'website_domain' => $order->website->domain,
            'excerpt' => $this->message->body
                ? str($this->message->body)->limit(120)->toString()
                : 'Sent an attachment.',
        ];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $order = $this->message->order;
        $route = $notifiable->role === UserRole::Publisher
            ? 'publisher.orders.show'
            : 'advertiser.orders.show';

        return (new MailMessage)
            ->subject('New message about order #'.$order->id)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->message->sender->name.' sent a message about '.$order->website->domain.'.')
            ->line($this->message->body
                ? str($this->message->body)->limit(300)->toString()
                : 'The message includes an attachment.')
            ->action('Open order conversation', route($route, $order))
            ->line('You can turn off order-message emails in your LINKMETRICS profile settings.');
    }
}
