<?php

namespace Tests\Feature;

use App\Events\TaskReorderApplied;
use App\Events\TaskReorderPending;
use App\Models\ListMember;
use App\Models\Task;
use App\Models\TodoList;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class TaskReorderTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $collaborator;
    private TodoList $list;
    private array $tasks;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create();
        $this->collaborator = User::factory()->create();

        $this->list = TodoList::create([
            'title' => 'Test List',
            'owner_id' => $this->owner->id,
            'is_shared' => true,
        ]);

        ListMember::create(['todo_list_id' => $this->list->id, 'user_id' => $this->owner->id, 'role' => 'owner']);
        ListMember::create(['todo_list_id' => $this->list->id, 'user_id' => $this->collaborator->id, 'role' => 'collaborator']);

        $this->tasks = [];
        for ($i = 1; $i <= 3; $i++) {
            $this->tasks[] = Task::create([
                'todo_list_id' => $this->list->id,
                'title' => "Task $i",
                'sequence' => $i,
                'created_by' => $this->owner->id,
            ]);
        }
    }

    public function test_reorder_succeeds_with_correct_version(): void
    {
        $response = $this->actingAs($this->owner)->postJson("/api/lists/{$this->list->id}/tasks/reorder", [
            'ordered_task_ids' => [$this->tasks[2]->id, $this->tasks[0]->id, $this->tasks[1]->id],
            'order_version' => 1,
        ]);

        $response->assertOk();
        $response->assertJsonPath('order_version', 2);

        $this->assertDatabaseHas('tasks', ['id' => $this->tasks[2]->id, 'sequence' => 1]);
        $this->assertDatabaseHas('tasks', ['id' => $this->tasks[0]->id, 'sequence' => 2]);
        $this->assertDatabaseHas('tasks', ['id' => $this->tasks[1]->id, 'sequence' => 3]);
    }

    public function test_reorder_dispatches_pre_apply_notification_for_shared_list(): void
    {
        Event::fake([TaskReorderPending::class, TaskReorderApplied::class]);

        $this->actingAs($this->owner)->postJson("/api/lists/{$this->list->id}/tasks/reorder", [
            'ordered_task_ids' => [$this->tasks[2]->id, $this->tasks[0]->id, $this->tasks[1]->id],
            'order_version' => 1,
        ]);

        Event::assertDispatched(TaskReorderPending::class, function ($event) {
            return $event->list->id === $this->list->id
                && $event->actingUser->id === $this->owner->id
                && $event->previousVersion === 1;
        });

        Event::assertDispatched(TaskReorderApplied::class);
    }

    public function test_reorder_returns_409_on_stale_version(): void
    {
        $response = $this->actingAs($this->owner)->postJson("/api/lists/{$this->list->id}/tasks/reorder", [
            'ordered_task_ids' => [$this->tasks[2]->id, $this->tasks[0]->id, $this->tasks[1]->id],
            'order_version' => 99,
        ]);

        $response->assertStatus(409);
        $response->assertJsonStructure(['message', 'current_state']);
    }

    public function test_reorder_rejects_mismatched_task_ids(): void
    {
        $response = $this->actingAs($this->owner)->postJson("/api/lists/{$this->list->id}/tasks/reorder", [
            'ordered_task_ids' => [$this->tasks[0]->id, $this->tasks[1]->id],
            'order_version' => 1,
        ]);

        $response->assertStatus(422);
    }

    public function test_reorder_rejects_duplicate_task_ids(): void
    {
        $response = $this->actingAs($this->owner)->postJson("/api/lists/{$this->list->id}/tasks/reorder", [
            'ordered_task_ids' => [$this->tasks[0]->id, $this->tasks[0]->id, $this->tasks[1]->id],
            'order_version' => 1,
        ]);

        $response->assertStatus(422);
    }

    public function test_reorder_rejects_invalid_task_ids(): void
    {
        $response = $this->actingAs($this->owner)->postJson("/api/lists/{$this->list->id}/tasks/reorder", [
            'ordered_task_ids' => [$this->tasks[0]->id, $this->tasks[1]->id, 99999],
            'order_version' => 1,
        ]);

        $response->assertStatus(422);
    }

    public function test_unauthorized_user_cannot_reorder(): void
    {
        $stranger = User::factory()->create();

        $response = $this->actingAs($stranger)->postJson("/api/lists/{$this->list->id}/tasks/reorder", [
            'ordered_task_ids' => [$this->tasks[2]->id, $this->tasks[0]->id, $this->tasks[1]->id],
            'order_version' => 1,
        ]);

        $response->assertStatus(403);
    }

    public function test_collaborator_can_reorder(): void
    {
        $response = $this->actingAs($this->collaborator)->postJson("/api/lists/{$this->list->id}/tasks/reorder", [
            'ordered_task_ids' => [$this->tasks[1]->id, $this->tasks[2]->id, $this->tasks[0]->id],
            'order_version' => 1,
        ]);

        $response->assertOk();
        $response->assertJsonPath('order_version', 2);
    }

    public function test_activity_log_created_on_reorder(): void
    {
        $this->actingAs($this->owner)->postJson("/api/lists/{$this->list->id}/tasks/reorder", [
            'ordered_task_ids' => [$this->tasks[2]->id, $this->tasks[0]->id, $this->tasks[1]->id],
            'order_version' => 1,
        ]);

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->owner->id,
            'todo_list_id' => $this->list->id,
            'event_type' => 'task_reorder_initiated',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->owner->id,
            'todo_list_id' => $this->list->id,
            'event_type' => 'task_reorder_committed',
        ]);
    }
}
