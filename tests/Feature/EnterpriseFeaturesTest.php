<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectCustomField;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class EnterpriseFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Project $project;
    protected Task $taskA;
    protected Task $taskB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->project = Project::create([
            'name'     => 'Enterprise Project',
            'status'   => 'active',
            'owner_id' => $this->user->id,
        ]);

        $this->taskA = Task::create([
            'title'      => 'Task A',
            'status'     => 'todo',
            'priority'   => 'medium',
            'project_id' => $this->project->id,
            'created_by' => $this->user->id,
        ]);

        $this->taskB = Task::create([
            'title'      => 'Task B',
            'status'     => 'todo',
            'priority'   => 'medium',
            'project_id' => $this->project->id,
            'created_by' => $this->user->id,
        ]);
    }

    public function test_it_can_manage_task_dependencies_and_enforce_done_status()
    {
        Sanctum::actingAs($this->user);

        // 1. Add Task B as a dependency of Task A
        $response = $this->postJson("/api/v1/tasks/{$this->taskA->id}/dependencies", [
            'depends_on_task_id' => $this->taskB->id,
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('task_dependencies', [
            'task_id'            => $this->taskA->id,
            'depends_on_task_id' => $this->taskB->id,
        ]);

        // 2. Self dependency should fail
        $responseSelf = $this->postJson("/api/v1/tasks/{$this->taskA->id}/dependencies", [
            'depends_on_task_id' => $this->taskA->id,
        ]);
        $responseSelf->assertStatus(422);

        // 3. Trying to complete Task A (which is blocked by Task B) should fail
        $responseCompleteA = $this->putJson("/api/v1/tasks/{$this->taskA->id}", [
            'status' => 'done',
        ]);
        $responseCompleteA->assertStatus(422);

        // 4. Complete Task B
        $responseCompleteB = $this->putJson("/api/v1/tasks/{$this->taskB->id}", [
            'status' => 'done',
        ]);
        $responseCompleteB->assertStatus(200);

        // 5. Complete Task A (should succeed now)
        $responseCompleteA2 = $this->putJson("/api/v1/tasks/{$this->taskA->id}", [
            'status' => 'done',
        ]);
        $responseCompleteA2->assertStatus(200);
        $this->assertEquals('done', $this->taskA->fresh()->status);
    }

    public function test_it_can_toggle_watching_a_task()
    {
        Sanctum::actingAs($this->user);

        // Watch task A
        $response = $this->postJson("/api/v1/tasks/{$this->taskA->id}/watch");
        $response->assertStatus(200)->assertJsonPath('is_watching', true);
        $this->assertDatabaseHas('task_watchers', [
            'task_id' => $this->taskA->id,
            'user_id' => $this->user->id,
        ]);

        // Unwatch task A
        $response2 = $this->postJson("/api/v1/tasks/{$this->taskA->id}/watch");
        $response2->assertStatus(200)->assertJsonPath('is_watching', false);
        $this->assertDatabaseMissing('task_watchers', [
            'task_id' => $this->taskA->id,
            'user_id' => $this->user->id,
        ]);
    }

    public function test_it_can_manage_custom_fields_and_values()
    {
        Sanctum::actingAs($this->user);

        // 1. Create a custom field
        $response = $this->postJson("/api/v1/projects/{$this->project->id}/custom-fields", [
            'name' => 'Staging Link',
            'type' => 'text',
        ]);

        $response->assertStatus(201);
        $fieldId = $response->json('data.id');

        $this->assertDatabaseHas('project_custom_fields', [
            'project_id' => $this->project->id,
            'name'       => 'Staging Link',
            'type'       => 'text',
        ]);

        // 2. Save value for task A
        $responseValue = $this->postJson("/api/v1/tasks/{$this->taskA->id}/custom-fields", [
            'values' => [
                [
                    'field_id' => $fieldId,
                    'value'    => 'https://staging.test/url',
                ]
            ],
        ]);

        $responseValue->assertStatus(200);
        $this->assertDatabaseHas('task_custom_field_values', [
            'task_id'  => $this->taskA->id,
            'field_id' => $fieldId,
            'value'    => 'https://staging.test/url',
        ]);
    }

    public function test_it_can_export_timesheet_report_as_csv()
    {
        Sanctum::actingAs($this->user);

        $response = $this->get("/api/v1/projects/{$this->project->id}/export/timesheet");
        
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }
}
