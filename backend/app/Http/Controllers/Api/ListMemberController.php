<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddMemberRequest;
use App\Http\Resources\ListMemberResource;
use App\Models\ListMember;
use App\Models\TodoList;
use App\Models\User;
use App\Notifications\AddedToListNotification;
use App\Services\ActivityLogService;
use Illuminate\Http\Request;

class ListMemberController extends Controller
{
    public function __construct(
        private ActivityLogService $activityLogService,
    ) {}

    public function index(Request $request, TodoList $list)
    {
        $this->authorize('view', $list);

        return ListMemberResource::collection($list->members()->with('user')->get());
    }

    public function store(AddMemberRequest $request, TodoList $list)
    {
        $this->authorize('addMember', $list);

        $user = User::where('email', $request->email)->firstOrFail();

        $member = ListMember::create([
            'todo_list_id' => $list->id,
            'user_id' => $user->id,
            'role' => 'collaborator',
            'joined_at' => now(),
        ]);

        if (! $list->is_shared) {
            $list->update(['is_shared' => true]);
        }

        $this->activityLogService->log(
            $request->user(), $list, null, 'collaborator_added',
            ['added_user_id' => $user->id, 'added_user_name' => $user->name]
        );

        $user->notify(new AddedToListNotification($list, $request->user()));

        return new ListMemberResource($member->load('user'));
    }

    public function destroy(Request $request, TodoList $list, User $user)
    {
        $this->authorize('removeMember', $list);
        abort_if($list->isOwner($user), 422, 'Cannot remove the owner from the list.');

        $list->members()->where('user_id', $user->id)->delete();

        if ($list->members()->count() <= 1) {
            $list->update(['is_shared' => false]);
        }

        $this->activityLogService->log(
            $request->user(), $list, null, 'collaborator_removed',
            ['removed_user_id' => $user->id, 'removed_user_name' => $user->name]
        );

        return response()->json(['message' => 'Member removed.']);
    }
}
