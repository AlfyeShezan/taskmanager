<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Project $project;
    protected Task $task;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->project = Project::create([
            'name'     => 'Project A',
            'status'   => 'active',
            'owner_id' => $this->user->id,
        ]);

        $this->project->members()->attach($this->user->id, [
            'role'      => 'owner',
            'joined_at' => now(),
        ]);

        $this->task = Task::create([
            'title'      => 'Original Task',
            'status'     => 'todo',
            'priority'   => 'medium',
            'project_id' => $this->project->id,
            'created_by' => $this->user->id,
        ]);
    }

    public function test_user_can_create_task()
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson("/api/v1/projects/{$this->project->id}/tasks", [
            'title'       => 'New Task Title',
            'priority'    => 'high',
            'description' => 'A test task',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('tasks', ['title' => 'New Task Title']);
    }

    public function test_user_can_update_task()
    {
        Sanctum::actingAs($this->user);

        $response = $this->putJson("/api/v1/tasks/{$this->task->id}", [
            'title'  => 'Updated Task Title',
            'status' => 'in_progress',
        ]);

        $response->assertStatus(200);
        $this->assertEquals('Updated Task Title', $this->task->fresh()->title);
        $this->assertEquals('in_progress', $this->task->fresh()->status);
    }

    public function test_user_can_fetch_task_detail()
    {
        Sanctum::actingAs($this->user);

        $response = $this->getJson("/api/v1/tasks/{$this->task->id}");

        $response->assertStatus(200);
        $response->assertJsonPath('data.title', 'Original Task');
    }

    public function test_user_can_update_task_positions()
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson("/api/v1/projects/{$this->project->id}/tasks/positions", [
            'tasks' => [
                [
                    'id'       => $this->task->id,
                    'status'   => 'review',
                    'position' => 5,
                ]
            ],
        ]);

        $response->assertStatus(200);
        $this->assertEquals('review', $this->task->fresh()->status);
        $this->assertEquals(5, $this->task->fresh()->position);
    }

    public function test_user_can_delete_task()
    {
        Sanctum::actingAs($this->user);

        $response = $this->deleteJson("/api/v1/tasks/{$this->task->id}");

        $response->assertStatus(200);
        $this->assertSoftDeleted($this->task);
    }
}
