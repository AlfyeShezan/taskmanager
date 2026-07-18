<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskChecklistItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ChecklistTest extends TestCase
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
            'name'        => 'Test Project',
            'description' => 'Test Description',
            'status'      => 'active',
            'owner_id'    => $this->user->id,
        ]);
        $this->task = Task::create([
            'title'      => 'Test Task',
            'status'     => 'todo',
            'priority'   => 'medium',
            'project_id' => $this->project->id,
            'created_by' => $this->user->id,
        ]);

        Sanctum::actingAs($this->user);
    }

    public function test_it_can_manage_checklist_items()
    {
        // 1. Create a checklist item
        $response = $this->postJson("/api/v1/tasks/{$this->task->id}/checklist-items", [
            'title' => 'Implement Auth System',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.title', 'Implement Auth System')
            ->assertJsonPath('data.is_completed', false);

        $itemId = $response->json('data.id');

        // 2. Fetch checklist items
        $response = $this->getJson("/api/v1/tasks/{$this->task->id}/checklist-items");
        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Implement Auth System');

        // 3. Update checklist item (Toggle completion)
        $response = $this->putJson("/api/v1/tasks/{$this->task->id}/checklist-items/{$itemId}", [
            'is_completed' => true,
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.is_completed', true);

        // 4. Check stats in task index
        $response = $this->getJson("/api/v1/projects/{$this->project->id}/tasks");
        $response->assertStatus(200)
            ->assertJsonPath('data.0.checklist_stats.total', 1)
            ->assertJsonPath('data.0.checklist_stats.completed', 1);

        // 5. Delete checklist item
        $this->deleteJson("/api/v1/tasks/{$this->task->id}/checklist-items/{$itemId}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('task_checklist_items', ['id' => $itemId]);
    }

    public function test_it_cascade_deletes_on_task_delete()
    {
        $item = TaskChecklistItem::create([
            'task_id'      => $this->task->id,
            'title'        => 'Test subtask',
            'is_completed' => false,
        ]);

        $this->assertDatabaseHas('task_checklist_items', ['id' => $item->id]);

        // Force delete task to test DB constraint
        $this->task->forceDelete();
        $this->assertDatabaseMissing('task_checklist_items', ['id' => $item->id]);
    }
}
