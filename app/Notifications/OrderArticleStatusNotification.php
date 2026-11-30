<?php

namespace App\Notifications;

use App\Enums\UserRole;
use App\Models\OrderArticle;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrderArticleStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly OrderArticle $article,
        private readonly string $actorName,
        private readonly string $excerpt,
    ) {}

    public function via(object $notifiable): array
    {
        return $notifiable->email_order_messages ? ['database', 'mail'] : ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $order = $this->article->order;

        return [
            'order_id' => $order->id,
            'article_id' => $this->article->id,
            'sender_name' => $this->actorName,
            'website_domain' => $order->website->domain,
            'status' => $this->article->status,
            'excerpt' => $this->excerpt,
        ];
    }

    public function toMail(User $notifiable): MailMessage
    {
        $order = $this->article->order;
        $route = $notifiable->role === UserRole::Publisher
            ? 'publisher.orders.show'
            : 'advertiser.orders.show';

        return (new MailMessage)
            ->subject('Article update for order #'.$order->id)
            ->greeting('Hello '.$notifiable->name.',')
            ->line($this->excerpt)
            ->line('Current article status: '.str($this->article->status)->replace('_', ' ')->headline().'.')
            ->action('Open order', route($route, $order));
    }
}
