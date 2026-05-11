<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Models\TodoList;
use App\Models\User;
use App\Notifications\TaskAssignedNotification;
use App\Notifications\TaskCompletedNotification;
use App\Notifications\TaskEditedNotification;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function __construct(
        private ActivityLogService $activityLogService,
    ) {}

    public function index(Request $request, TodoList $list)
    {
        $this->authorize('view', $list);

        $tasks = $list->tasks()->with(['assignee', 'creator'])->orderBy('sequence')->get();

        return TaskResource::collection($tasks);
    }

    public function store(StoreTaskRequest $request, TodoList $list)
    {
        $this->authorize('create', [Task::class, $list]);

        $maxSequence = $list->tasks()->max('sequence') ?? 0;

        $task = $list->tasks()->create([
            ...$request->validated(),
            'sequence' => $maxSequence + 1,
            'created_by' => $request->user()->id,
        ]);

        $this->activityLogService->log(
            $request->user(), $list, $task, 'task_created',
            ['title' => $task->title]
        );

        if ($task->assigned_to && $task->assigned_to !== $request->user()->id) {
            User::find($task->assigned_to)?->notify(new TaskAssignedNotification($task, $request->user()));
        }

        return new TaskResource($task->load(['assignee', 'creator']));
    }

    public function show(Request $request, TodoList $list, Task $task)
    {
        $this->authorize('view', $task);
        abort_unless($task->todo_list_id === $list->id, 404);

        return new TaskResource($task->load(['assignee', 'creator']));
    }

    public function update(UpdateTaskRequest $request, TodoList $list, Task $task)
    {
        $this->authorize('update', $task);
        abort_unless($task->todo_list_id === $list->id, 404);

        $wasCompleted = $task->status === 'completed';

        $task->update([
            ...$request->validated(),
            'updated_by' => $request->user()->id,
        ]);

        if (! $wasCompleted && $task->status === 'completed') {
            $task->update(['completed_at' => now()]);
            $this->activityLogService->log($request->user(), $list, $task, 'task_completed');
            $this->notifyMembers($list, $request->user(), new TaskCompletedNotification($task, $request->user()));
        } else {
            $this->activityLogService->log(
                $request->user(), $list, $task, 'task_updated',
                ['changes' => $task->getChanges()]
            );
            if ($list->is_shared) {
                $this->notifyMembers($list, $request->user(), new TaskEditedNotification($task, $request->user()));
            }
        }

        if ($task->wasChanged('assigned_to') && $task->assigned_to && $task->assigned_to !== $request->user()->id) {
            User::find($task->assigned_to)?->notify(new TaskAssignedNotification($task, $request->user()));
        }

        return new TaskResource($task->fresh()->load(['assignee', 'creator']));
    }

    public function destroy(Request $request, TodoList $list, Task $task)
    {
        $this->authorize('delete', $task);
        abort_unless($task->todo_list_id === $list->id, 404);

        $this->activityLogService->log(
            $request->user(), $list, $task, 'task_deleted',
            ['title' => $task->title]
        );

        $task->delete();

        return response()->json(['message' => 'Task deleted.']);
    }

    private function notifyMembers(TodoList $list, User $exceptUser, $notification): void
    {
        $members = $list->users()->where('users.id', '!=', $exceptUser->id)->get();
        foreach ($members as $member) {
            $member->notify(clone $notification);
        }
    }
}
