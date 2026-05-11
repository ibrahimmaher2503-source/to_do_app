<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TodoList extends Model
{
    use HasFactory;

    protected $fillable = ['title', 'description', 'owner_id', 'is_shared', 'order_version'];

    protected $casts = [
        'is_shared' => 'boolean',
        'order_version' => 'integer',
    ];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function members(): HasMany
    {
        return $this->hasMany(ListMember::class, 'todo_list_id');
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'list_members', 'todo_list_id', 'user_id')
            ->withPivot('role', 'permissions', 'joined_at');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'todo_list_id')->orderBy('sequence');
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class, 'todo_list_id');
    }

    public function isOwner(User $user): bool
    {
        return $this->owner_id === $user->id;
    }

    public function isMember(User $user): bool
    {
        return $this->members()->where('user_id', $user->id)->exists();
    }
}
