<?php

namespace App\Notifications;

use App\Models\TodoList;
use App\Models\User;
use Illuminate\Notifications\Notification;

class AddedToListNotification extends Notification
{
    public function __construct(
        private TodoList $list,
        private User $addedBy,
    ) {}

    public function via($notifiable): array
    {
        return ['database'];
    }

    public function toArray($notifiable): array
    {
        return [
            'type' => 'added_to_list',
            'list_id' => $this->list->id,
            'list_title' => $this->list->title,
            'added_by_id' => $this->addedBy->id,
            'added_by_name' => $this->addedBy->name,
            'message' => "{$this->addedBy->name} added you to the shared list \"{$this->list->title}\".",
        ];
    }
}
