<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\ListMember;
use App\Models\Task;
use App\Models\TodoList;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $alice = User::create([
            'name' => 'Alice Johnson',
            'email' => 'alice@example.com',
            'password' => Hash::make('password'),
        ]);

        $bob = User::create([
            'name' => 'Bob Smith',
            'email' => 'bob@example.com',
            'password' => Hash::make('password'),
        ]);

        $carol = User::create([
            'name' => 'Carol Williams',
            'email' => 'carol@example.com',
            'password' => Hash::make('password'),
        ]);

        // Alice's personal list
        $personal = TodoList::create([
            'title' => 'My Personal Tasks',
            'description' => 'Day-to-day personal errands',
            'owner_id' => $alice->id,
        ]);
        ListMember::create(['todo_list_id' => $personal->id, 'user_id' => $alice->id, 'role' => 'owner']);

        $personalTasks = [
            ['title' => 'Buy groceries', 'priority' => 'medium', 'status' => 'pending'],
            ['title' => 'Pay electricity bill', 'priority' => 'high', 'status' => 'completed'],
            ['title' => 'Schedule dentist appointment', 'priority' => 'low', 'status' => 'pending'],
            ['title' => 'Read Laravel docs', 'priority' => 'medium', 'status' => 'in_progress'],
        ];
        foreach ($personalTasks as $i => $data) {
            Task::create([
                'todo_list_id' => $personal->id,
                'title' => $data['title'],
                'priority' => $data['priority'],
                'status' => $data['status'],
                'sequence' => $i + 1,
                'created_by' => $alice->id,
                'completed_at' => $data['status'] === 'completed' ? now() : null,
            ]);
        }

        // Shared project list (Alice owner, Bob & Carol collaborators)
        $shared = TodoList::create([
            'title' => 'Website Redesign',
            'description' => 'Tasks for the Q3 website redesign project',
            'owner_id' => $alice->id,
            'is_shared' => true,
        ]);
        ListMember::create(['todo_list_id' => $shared->id, 'user_id' => $alice->id, 'role' => 'owner']);
        ListMember::create(['todo_list_id' => $shared->id, 'user_id' => $bob->id, 'role' => 'collaborator']);
        ListMember::create(['todo_list_id' => $shared->id, 'user_id' => $carol->id, 'role' => 'collaborator']);

        $sharedTasks = [
            ['title' => 'Design homepage mockup', 'priority' => 'high', 'status' => 'completed', 'assigned_to' => $carol->id, 'created_by' => $alice->id],
            ['title' => 'Implement navigation component', 'priority' => 'high', 'status' => 'in_progress', 'assigned_to' => $bob->id, 'created_by' => $alice->id],
            ['title' => 'Set up CI/CD pipeline', 'priority' => 'medium', 'status' => 'pending', 'assigned_to' => $bob->id, 'created_by' => $bob->id],
            ['title' => 'Write API documentation', 'priority' => 'medium', 'status' => 'pending', 'assigned_to' => $alice->id, 'created_by' => $carol->id],
            ['title' => 'User testing session', 'priority' => 'low', 'status' => 'pending', 'assigned_to' => $carol->id, 'created_by' => $alice->id],
            ['title' => 'Performance audit', 'priority' => 'high', 'status' => 'pending', 'assigned_to' => null, 'created_by' => $bob->id],
        ];
        foreach ($sharedTasks as $i => $data) {
            Task::create([
                'todo_list_id' => $shared->id,
                'title' => $data['title'],
                'priority' => $data['priority'],
                'status' => $data['status'],
                'assigned_to' => $data['assigned_to'],
                'sequence' => $i + 1,
                'created_by' => $data['created_by'],
                'completed_at' => $data['status'] === 'completed' ? now() : null,
            ]);
        }

        // Bob's personal list
        $bobList = TodoList::create([
            'title' => 'Learning Goals',
            'description' => 'Tech skills to learn this quarter',
            'owner_id' => $bob->id,
        ]);
        ListMember::create(['todo_list_id' => $bobList->id, 'user_id' => $bob->id, 'role' => 'owner']);

        $bobTasks = [
            ['title' => 'Complete React course', 'priority' => 'high', 'status' => 'in_progress'],
            ['title' => 'Learn Docker basics', 'priority' => 'medium', 'status' => 'pending'],
            ['title' => 'Read Clean Code book', 'priority' => 'low', 'status' => 'pending'],
        ];
        foreach ($bobTasks as $i => $data) {
            Task::create([
                'todo_list_id' => $bobList->id,
                'title' => $data['title'],
                'priority' => $data['priority'],
                'status' => $data['status'],
                'sequence' => $i + 1,
                'created_by' => $bob->id,
            ]);
        }

        // Activity logs for the shared list
        $events = [
            ['user' => $alice, 'type' => 'list_created', 'meta' => null],
            ['user' => $alice, 'type' => 'collaborator_added', 'meta' => ['added_user_name' => 'Bob Smith']],
            ['user' => $alice, 'type' => 'collaborator_added', 'meta' => ['added_user_name' => 'Carol Williams']],
            ['user' => $alice, 'type' => 'task_created', 'meta' => ['title' => 'Design homepage mockup']],
            ['user' => $bob, 'type' => 'task_created', 'meta' => ['title' => 'Set up CI/CD pipeline']],
            ['user' => $carol, 'type' => 'task_completed', 'meta' => ['title' => 'Design homepage mockup']],
        ];
        foreach ($events as $event) {
            ActivityLog::create([
                'user_id' => $event['user']->id,
                'todo_list_id' => $shared->id,
                'event_type' => $event['type'],
                'metadata' => $event['meta'],
                'created_at' => now(),
            ]);
        }
    }
}
