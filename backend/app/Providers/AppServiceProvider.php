<?php

namespace App\Providers;

use App\Events\TaskReorderApplied;
use App\Events\TaskReorderPending;
use App\Listeners\SendReorderAppliedNotification;
use App\Listeners\SendReorderPendingNotification;
use App\Models\Task;
use App\Models\TodoList;
use App\Policies\TaskPolicy;
use App\Policies\TodoListPolicy;
use App\Services\ActivityLogService;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ActivityLogService::class);
    }

    public function boot(): void
    {
        Gate::policy(TodoList::class, TodoListPolicy::class);
        Gate::policy(Task::class, TaskPolicy::class);

        Event::listen(TaskReorderPending::class, SendReorderPendingNotification::class);
        Event::listen(TaskReorderApplied::class, SendReorderAppliedNotification::class);
    }
}
