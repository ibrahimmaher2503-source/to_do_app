<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReorderTasksRequest;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Models\TodoList;
use App\Services\TaskReorderService;

class TaskReorderController extends Controller
{
    public function __construct(
        private TaskReorderService $reorderService,
    ) {}

    public function reorder(ReorderTasksRequest $request, TodoList $list)
    {
        $this->authorize('reorder', [Task::class, $list]);

        $result = $this->reorderService->reorder(
            list: $list,
            actingUser: $request->user(),
            orderedTaskIds: $request->validated('ordered_task_ids'),
            submittedVersion: $request->validated('order_version'),
        );

        return response()->json([
            'tasks' => TaskResource::collection($result['tasks']),
            'order_version' => $result['order_version'],
        ]);
    }
}
