<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class TaskDueReminder extends Notification
{
    use Queueable;

    public function __construct(
        private string $taskTitle,
        private string $dueAt,
        private ?string $actionUrl = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'title' => __('notifications.task_due_title'),
            'body' => __('notifications.task_due_body', ['title' => $this->taskTitle, 'due' => $this->dueAt]),
            'action_url' => $this->actionUrl,
            'icon' => 'task',
        ];
    }
}
