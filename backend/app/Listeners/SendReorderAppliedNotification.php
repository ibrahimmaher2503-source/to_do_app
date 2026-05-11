<?php

namespace App\Listeners;

use App\Events\TaskReorderApplied;
use App\Notifications\ReorderAppliedNotification;

class SendReorderAppliedNotification
{
    public function handle(TaskReorderApplied $event): void
    {
        $collaborators = $event->list->users()
            ->where('users.id', '!=', $event->actingUser->id)
            ->get();

        foreach ($collaborators as $collaborator) {
            $collaborator->notify(
                new ReorderAppliedNotification(
                    $event->list,
                    $event->actingUser,
                )
            );
        }
    }
}
