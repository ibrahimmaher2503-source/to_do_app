<?php

namespace App\Listeners;

use App\Events\TaskReorderPending;
use App\Notifications\ReorderPendingNotification;

class SendReorderPendingNotification
{
    public function handle(TaskReorderPending $event): void
    {
        $collaborators = $event->list->users()
            ->where('users.id', '!=', $event->actingUser->id)
            ->get();

        foreach ($collaborators as $collaborator) {
            $collaborator->notify(
                new ReorderPendingNotification(
                    $event->list,
                    $event->actingUser,
                    $event->previousVersion,
                )
            );
        }
    }
}
