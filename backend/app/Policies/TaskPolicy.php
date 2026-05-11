<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\TodoList;
use App\Models\User;

class TaskPolicy
{
    public function view(User $user, Task $task): bool
    {
        $list = $task->todoList;

        return $list->isOwner($user) || $list->isMember($user);
    }

    public function create(User $user, TodoList $list): bool
    {
        return $list->isOwner($user) || $list->isMember($user);
    }

    public function update(User $user, Task $task): bool
    {
        $list = $task->todoList;

        return $list->isOwner($user) || $list->isMember($user);
    }

    public function delete(User $user, Task $task): bool
    {
        $list = $task->todoList;

        return $list->isOwner($user) || $list->isMember($user);
    }

    public function reorder(User $user, TodoList $list): bool
    {
        return $list->isOwner($user) || $list->isMember($user);
    }
}
