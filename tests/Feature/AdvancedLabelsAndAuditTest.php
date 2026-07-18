<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskChecklistItem;
use App\Models\TaskLabel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdvancedLabelsAndAuditTest extends TestCase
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
            'name'     => 'Labels Project',
            'owner_id' => $this->user->id,
        ]);
        $this->task = Task::create([
            'title'      => 'Parent Task',
            'project_id' => $this->project->id,
            'created_by' => $this->user->id,
        ]);
    }

    public function test_can_create_and_attach_label_to_task()
    {
        Sanctum::actingAs($this->user);

        $createResponse = $this->postJson("/api/v1/projects/{$this->project->id}/labels", [
            'name'  => 'Frontend Bug',
            'color' => '#ef4444',
        ]);

        $createResponse->assertStatus(201);
        $labelId = $createResponse->json('data.id');

        $attachResponse = $this->postJson("/api/v1/tasks/{$this->task->id}/labels", [
            'label_id' => $labelId,
        ]);

        $attachResponse->assertStatus(200);
        $this->assertDatabaseHas('task_label_pivot', [
            'task_id'       => $this->task->id,
            'task_label_id' => $labelId,
        ]);
    }

    public function test_can_convert_checklist_item_to_standalone_task()
    {
        Sanctum::actingAs($this->user);

        $checklistItem = TaskChecklistItem::create([
            'task_id'      => $this->task->id,
            'title'        => 'Subtask Checklist Feature',
            'is_completed' => false,
            'position'     => 1,
        ]);

        $response = $this->postJson("/api/v1/tasks/{$this->task->id}/checklist-items/{$checklistItem->id}/convert");

        $response->assertStatus(201);
        $this->assertDatabaseMissing('task_checklist_items', ['id' => $checklistItem->id]);
        $this->assertDatabaseHas('tasks', [
            'title'      => 'Subtask Checklist Feature',
            'project_id' => $this->project->id,
        ]);
    }

    public function test_can_fetch_task_activity_logs()
    {
        Sanctum::actingAs($this->user);

        activity()
            ->performedOn($this->task)
            ->causedBy($this->user)
            ->log('mengubah status task menjadi in_progress');

        $response = $this->getJson("/api/v1/tasks/{$this->task->id}/activities");

        $response->assertStatus(200);
        $this->assertGreaterThanOrEqual(1, count($response->json('data')));
    }
}
