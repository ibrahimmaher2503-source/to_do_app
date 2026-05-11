<?php

namespace App\Policies;

use App\Models\TodoList;
use App\Models\User;

class TodoListPolicy
{
    public function view(User $user, TodoList $list): bool
    {
        return $list->isOwner($user) || $list->isMember($user);
    }

    public function update(User $user, TodoList $list): bool
    {
        return $list->isOwner($user);
    }

    public function delete(User $user, TodoList $list): bool
    {
        return $list->isOwner($user);
    }

    public function addMember(User $user, TodoList $list): bool
    {
        return $list->isOwner($user);
    }

    public function removeMember(User $user, TodoList $list): bool
    {
        return $list->isOwner($user);
    }
}
