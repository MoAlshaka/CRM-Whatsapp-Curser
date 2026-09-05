<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Notifications\TaskDueReminder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class NotifyDueTasksCommand extends Command
{
    protected $signature = 'tasks:notify-due';

    protected $description = 'Notify assignees about tasks that are due soon or overdue';

    public function handle(): int
    {
        $tasks = Task::query()
            ->with('assignee')
            ->where('status', 'pending')
            ->whereNotNull('assigned_to')
            ->whereNotNull('due_at')
            ->where('due_at', '<=', now()->addDay())
            ->get();

        $sent = 0;

        foreach ($tasks as $task) {
            if (! $task->assignee) {
                continue;
            }

            $alreadyNotified = DB::table('notifications')
                ->where('notifiable_type', $task->assignee->getMorphClass())
                ->where('notifiable_id', $task->assignee->id)
                ->where('type', TaskDueReminder::class)
                ->where('created_at', '>=', now()->subDay())
                ->where('data', 'like', '%'.addcslashes($task->title, '%_').'%')
                ->exists();

            if ($alreadyNotified) {
                continue;
            }

            $task->assignee->notify(new TaskDueReminder(
                taskTitle: $task->title,
                dueAt: $task->due_at->toDateTimeString(),
                actionUrl: null,
            ));

            $sent++;
        }

        $this->info("Sent {$sent} task due notifications.");

        return self::SUCCESS;
    }
}
