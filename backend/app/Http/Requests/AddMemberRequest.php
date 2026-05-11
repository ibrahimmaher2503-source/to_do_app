<?php

namespace App\Http\Requests;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;

class AddMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => 'required|email|exists:users,email',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $list = $this->route('list');
            $user = User::where('email', $this->email)->first();

            if ($user && $list->isMember($user)) {
                $validator->errors()->add('email', 'User is already a member of this list.');
            }

            if ($list->members()->count() >= 3) {
                $validator->errors()->add('email', 'This list already has the maximum number of members (3).');
            }
        });
    }
}
