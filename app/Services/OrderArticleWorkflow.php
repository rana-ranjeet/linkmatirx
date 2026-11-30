<?php

namespace App\Services;

use App\Models\OrderArticle;
use App\Models\User;
use App\Notifications\OrderArticleStatusNotification;

class OrderArticleWorkflow
{
    public function announce(OrderArticle $article, User $actor, string $message): void
    {
        $order = $article->order()->with(['advertiser', 'publisher', 'website'])->firstOrFail();
        $recipient = $actor->id === $order->advertiser_id
            ? $order->publisher
            : $order->advertiser;

        $order->messages()->create([
            'sender_id' => $actor->id,
            'recipient_id' => $recipient->id,
            'body' => $message,
        ]);
        $order->touch();

        $recipient->notify(new OrderArticleStatusNotification($article->load('order.website', 'order.advertiser'), $actor->name, $message));
    }
}
