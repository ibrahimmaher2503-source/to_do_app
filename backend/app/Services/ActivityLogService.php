<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Task;
use App\Models\TodoList;
use App\Models\User;

class ActivityLogService
{
    public function log(
        User $user,
        ?TodoList $list,
        ?Task $task,
        string $eventType,
        ?array $metadata = null,
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => $user->id,
            'todo_list_id' => $list?->id,
            'task_id' => $task?->id,
            'event_type' => $eventType,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
    }
}
