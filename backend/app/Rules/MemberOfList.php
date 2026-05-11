<?php

namespace App\Rules;

use App\Models\TodoList;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class MemberOfList implements ValidationRule
{
    public function __construct(
        private ?TodoList $list,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value || ! $this->list) {
            return;
        }

        $user = User::find($value);
        if ($user && ! $this->list->isMember($user)) {
            $fail('The assigned user must be a member of this list.');
        }
    }
}
