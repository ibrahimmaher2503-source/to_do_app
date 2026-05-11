<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReorderTasksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'ordered_task_ids' => 'required|array|min:1',
            'ordered_task_ids.*' => 'required|integer|distinct',
            'order_version' => 'required|integer',
        ];
    }
}
