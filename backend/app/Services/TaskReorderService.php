<?php

namespace App\Services;

use App\Events\TaskReorderApplied;
use App\Events\TaskReorderPending;
use App\Exceptions\ConflictException;
use App\Models\Task;
use App\Models\TodoList;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TaskReorderService
{
    public function __construct(
        private ActivityLogService $activityLogService,
    ) {}

    public function reorder(TodoList $list, User $actingUser, array $orderedTaskIds, int $submittedVersion): array
    {
        // Step 1: Optimistic lock check
        if ($list->order_version !== $submittedVersion) {
            $currentTasks = $list->tasks()->orderBy('sequence')->with(['assignee', 'creator'])->get();
            throw new ConflictException(
                'Order version mismatch. The list has been modified by another user.',
                [
                    'tasks' => $currentTasks->toArray(),
                    'order_version' => $list->order_version,
                ]
            );
        }

        // Step 2: Validate all task IDs belong to this list
        $listTaskIds = $list->tasks()->pluck('id')->sort()->values()->toArray();
        $sortedSubmitted = collect($orderedTaskIds)->map(fn ($id) => (int) $id)->sort()->values()->toArray();

        if (count($orderedTaskIds) !== count($listTaskIds)) {
            throw ValidationException::withMessages([
                'ordered_task_ids' => 'The number of task IDs does not match the tasks in this list.',
            ]);
        }

        if ($sortedSubmitted !== $listTaskIds) {
            throw ValidationException::withMessages([
                'ordered_task_ids' => 'Task IDs do not match the tasks in this list.',
            ]);
        }

        // Step 3: Check for duplicate IDs
        if (count($orderedTaskIds) !== count(array_unique($orderedTaskIds))) {
            throw ValidationException::withMessages([
                'ordered_task_ids' => 'Duplicate task IDs found in reorder payload.',
            ]);
        }

        // Step 4: BEFORE saving — dispatch pre-apply notification
        if ($list->is_shared) {
            event(new TaskReorderPending($list, $actingUser, $submittedVersion));

            $this->activityLogService->log(
                $actingUser, $list, null, 'task_reorder_initiated',
                ['previous_version' => $submittedVersion]
            );
        }

        // Step 5: Apply reorder inside DB transaction
        return DB::transaction(function () use ($list, $actingUser, $orderedTaskIds, $submittedVersion) {
            // Re-check version with pessimistic lock
            $freshList = TodoList::where('id', $list->id)->lockForUpdate()->first();

            if ($freshList->order_version !== $submittedVersion) {
                $this->activityLogService->log(
                    $actingUser, $freshList, null, 'task_reorder_failed',
                    [
                        'reason' => 'version_conflict_during_transaction',
                        'submitted_version' => $submittedVersion,
                        'current_version' => $freshList->order_version,
                    ]
                );

                $currentTasks = $freshList->tasks()->orderBy('sequence')->with(['assignee', 'creator'])->get();
                throw new ConflictException(
                    'Concurrent modification detected. Another user modified the task order.',
                    [
                        'tasks' => $currentTasks->toArray(),
                        'order_version' => $freshList->order_version,
                    ]
                );
            }

            // Validate tasks still exist
            $existingCount = Task::whereIn('id', $orderedTaskIds)
                ->where('todo_list_id', $freshList->id)
                ->count();

            if ($existingCount !== count($orderedTaskIds)) {
                throw ValidationException::withMessages([
                    'ordered_task_ids' => 'Some tasks were deleted while you were reordering. Please refresh.',
                ]);
            }

            // Update sequences
            foreach ($orderedTaskIds as $index => $taskId) {
                Task::where('id', $taskId)->update([
                    'sequence' => $index + 1,
                    'updated_by' => $actingUser->id,
                ]);
            }

            // Increment version
            $freshList->increment('order_version');
            $freshList->refresh();

            $this->activityLogService->log(
                $actingUser, $freshList, null, 'task_reorder_committed',
                [
                    'new_version' => $freshList->order_version,
                    'task_order' => $orderedTaskIds,
                ]
            );

            if ($freshList->is_shared) {
                event(new TaskReorderApplied($freshList, $actingUser));
            }

            return [
                'tasks' => $freshList->tasks()->orderBy('sequence')->with(['assignee', 'creator'])->get(),
                'order_version' => $freshList->order_version,
            ];
        });
    }
}
