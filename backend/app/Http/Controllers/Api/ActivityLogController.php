<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ActivityLogResource;
use App\Models\TodoList;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request, TodoList $list)
    {
        $this->authorize('view', $list);

        $logs = $list->activityLogs()
            ->with('user')
            ->latest('created_at')
            ->paginate(50);

        return ActivityLogResource::collection($logs);
    }
}
