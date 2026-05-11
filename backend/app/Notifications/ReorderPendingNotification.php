<?php

namespace App\Notifications;

use App\Models\TodoList;
use App\Models\User;
use Illuminate\Notifications\Notification;

class ReorderPendingNotification extends Notification
{
    public function __construct(
        private TodoList $list,
        private User $actingUser,
        private int $previousVersion,
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'reorder_pending',
            'acting_user_id' => $this->actingUser->id,
            'acting_user_name' => $this->actingUser->name,
            'list_id' => $this->list->id,
            'list_title' => $this->list->title,
            'previous_version' => $this->previousVersion,
            'message' => "User {$this->actingUser->name} is updating the task order in shared list \"{$this->list->title}\".",
        ];
    }
}
