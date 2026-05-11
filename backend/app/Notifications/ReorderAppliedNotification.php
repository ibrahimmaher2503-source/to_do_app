<?php

namespace App\Notifications;

use App\Models\TodoList;
use App\Models\User;
use Illuminate\Notifications\Notification;

class ReorderAppliedNotification extends Notification
{
    public function __construct(
        private TodoList $list,
        private User $actingUser,
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'reorder_applied',
            'acting_user_id' => $this->actingUser->id,
            'acting_user_name' => $this->actingUser->name,
            'list_id' => $this->list->id,
            'list_title' => $this->list->title,
            'new_version' => $this->list->order_version,
            'message' => "User {$this->actingUser->name} has updated the task order in shared list \"{$this->list->title}\".",
        ];
    }
}
