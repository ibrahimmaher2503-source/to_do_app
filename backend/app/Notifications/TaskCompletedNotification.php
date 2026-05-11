<?php

namespace App\Notifications;

use App\Models\Task;
use App\Models\User;
use Illuminate\Notifications\Notification;

class TaskCompletedNotification extends Notification
{
    public function __construct(
        private Task $task,
        private User $completedBy,
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'task_completed',
            'task_id' => $this->task->id,
            'task_title' => $this->task->title,
            'list_id' => $this->task->todo_list_id,
            'completed_by_id' => $this->completedBy->id,
            'completed_by_name' => $this->completedBy->name,
            'message' => "{$this->completedBy->name} completed task \"{$this->task->title}\".",
        ];
    }
}
