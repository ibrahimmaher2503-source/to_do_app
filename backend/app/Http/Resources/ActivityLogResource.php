<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ActivityLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'user' => new UserResource($this->whenLoaded('user')),
            'todo_list_id' => $this->todo_list_id,
            'task_id' => $this->task_id,
            'event_type' => $this->event_type,
            'metadata' => $this->metadata,
            'created_at' => $this->created_at,
        ];
    }
}
