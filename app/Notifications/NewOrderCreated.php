<?php

namespace App\Notifications;

use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewOrderCreated extends Notification
{
    use Queueable;

    public function __construct(
        private Order $order,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => __('notifications.new_order_title'),
            'body' => __('notifications.new_order_body', ['number' => $this->order->order_number ?? $this->order->id]),
            'action_url' => route('app.orders', ['locale' => app()->getLocale()]),
            'icon' => 'order',
        ];
    }
}
