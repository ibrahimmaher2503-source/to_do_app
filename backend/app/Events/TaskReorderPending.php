<?php

namespace App\Events;

use App\Models\TodoList;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TaskReorderPending
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public readonly TodoList $list,
        public readonly User $actingUser,
        public readonly int $previousVersion,
    ) {}
}
