<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTodoListRequest;
use App\Http\Requests\UpdateTodoListRequest;
use App\Http\Resources\TodoListResource;
use App\Models\ListMember;
use App\Models\TodoList;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TodoListController extends Controller
{
    public function __construct(
        private ActivityLogService $activityLogService,
    ) {}

    public function index(Request $request)
    {
        $userId = $request->user()->id;

        $lists = TodoList::where('owner_id', $userId)
            ->orWhereHas('members', fn ($q) => $q->where('user_id', $userId))
            ->withCount('tasks')
            ->with(['owner', 'members.user'])
            ->latest()
            ->paginate(20);

        return TodoListResource::collection($lists);
    }

    public function store(StoreTodoListRequest $request)
    {
        $list = DB::transaction(function () use ($request) {
            $list = TodoList::create([
                'title' => $request->title,
                'description' => $request->description,
                'owner_id' => $request->user()->id,
                'is_shared' => $request->boolean('is_shared', false),
            ]);

            ListMember::create([
                'todo_list_id' => $list->id,
                'user_id' => $request->user()->id,
                'role' => 'owner',
                'joined_at' => now(),
            ]);

            return $list;
        });

        $this->activityLogService->log($request->user(), $list, null, 'list_created');

        return new TodoListResource($list->load(['owner', 'members.user']));
    }

    public function show(Request $request, TodoList $list)
    {
        $this->authorize('view', $list);

        return new TodoListResource($list->load(['owner', 'members.user', 'tasks.assignee', 'tasks.creator']));
    }

    public function update(UpdateTodoListRequest $request, TodoList $list)
    {
        $this->authorize('update', $list);
        $list->update($request->validated());

        return new TodoListResource($list->fresh()->load(['owner', 'members.user']));
    }

    public function destroy(Request $request, TodoList $list)
    {
        $this->authorize('delete', $list);
        $list->delete();

        return response()->json(['message' => 'List deleted.']);
    }
}
