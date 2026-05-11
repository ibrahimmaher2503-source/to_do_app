<?php

namespace App\Notifications;

use App\Models\Task;
use App\Models\User;
use Illuminate\Notifications\Notification;

class TaskEditedNotification extends Notification
{
    public function __construct(
        private Task $task,
        private User $editedBy,
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'task_edited',
            'task_id' => $this->task->id,
            'task_title' => $this->task->title,
            'list_id' => $this->task->todo_list_id,
            'edited_by_id' => $this->editedBy->id,
            'edited_by_name' => $this->editedBy->name,
            'message' => "{$this->editedBy->name} edited task \"{$this->task->title}\".",
        ];
    }
}
