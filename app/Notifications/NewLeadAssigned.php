<?php

namespace App\Notifications;

use App\Models\Lead;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class NewLeadAssigned extends Notification
{
    use Queueable;

    public function __construct(
        private Lead $lead,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => __('notifications.new_lead_assigned_title'),
            'body' => __('notifications.new_lead_assigned_body', [
                'name' => $this->lead->contact?->name ?? '#'.$this->lead->id,
            ]),
            'action_url' => route('app.leads', ['locale' => app()->getLocale()]),
            'icon' => 'lead',
        ];
    }
}
