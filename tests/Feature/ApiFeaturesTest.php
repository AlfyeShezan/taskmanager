<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\TaskAttachment;
use App\Models\TaskTimeLog;
use App\Models\User;
use App\Notifications\TaskAssignedNotification;
use App\Notifications\TaskDeadlineNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiFeaturesTest extends TestCase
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
            'description' => 'Test Project Description',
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

    /** @test */
    public function it_can_manage_task_attachments()
    {
        Storage::fake('public');

        $file = UploadedFile::fake()->create('document.pdf', 500);

        // Upload attachment
        $response = $this->postJson("/api/v1/tasks/{$this->task->id}/attachments", [
            'file' => $file,
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('message', '1 file berhasil diupload');

        $attachmentId = $response->json('data.0.id');
        $this->assertDatabaseHas('task_attachments', [
            'id'       => $attachmentId,
            'filename' => 'document.pdf',
        ]);

        // Download attachment
        $downloadResponse = $this->get("/api/v1/tasks/{$this->task->id}/attachments/{$attachmentId}/download");
        $downloadResponse->assertStatus(200);

        // Delete attachment
        $deleteResponse = $this->deleteJson("/api/v1/tasks/{$this->task->id}/attachments/{$attachmentId}");
        $deleteResponse->assertStatus(200);

        $this->assertDatabaseMissing('task_attachments', [
            'id' => $attachmentId,
        ]);
    }

    /** @test */
    public function it_records_activity_logs_and_returns_them()
    {
        // Trigger activity: update task
        $this->putJson("/api/v1/tasks/{$this->task->id}", [
            'title'  => 'Updated Task Title',
            'status' => 'in_progress',
        ]);

        // Retrieve project activity logs
        $response = $this->getJson("/api/v1/projects/{$this->project->id}/activities");
        $response->assertStatus(200)
            ->assertJsonStructure(['data', 'meta']);

        $this->assertNotEmpty($response->json('data'));

        // Retrieve task activity logs
        $taskResponse = $this->getJson("/api/v1/tasks/{$this->task->id}/activities");
        $taskResponse->assertStatus(200)
            ->assertJsonStructure(['data', 'meta']);
    }

    /** @test */
    public function it_can_manage_time_tracking()
    {
        // 1. Log manual time
        $response = $this->postJson("/api/v1/tasks/{$this->task->id}/time-logs", [
            'hours'       => 2.5,
            'description' => 'Working on layout',
            'date'        => now()->format('Y-m-d'),
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('message', 'Log waktu berhasil disimpan');

        $this->assertEquals(2.5, $this->task->fresh()->actual_hours);

        // 2. Start timer
        $startResponse = $this->postJson("/api/v1/tasks/{$this->task->id}/time-logs/start");
        $startResponse->assertStatus(201)
            ->assertJsonPath('message', 'Timer berhasil dijalankan');

        // Cannot start duplicate timer
        $this->postJson("/api/v1/tasks/{$this->task->id}/time-logs/start")
            ->assertStatus(422);

        // 3. Stop timer
        $stopResponse = $this->postJson("/api/v1/tasks/{$this->task->id}/time-logs/stop", [
            'description' => 'Finished task component',
        ]);
        $stopResponse->assertStatus(200)
            ->assertJsonPath('message', 'Timer berhasil dihentikan');

        // Total hours should be accumulated
        $this->assertGreaterThan(2.5, $this->task->fresh()->actual_hours);

        // 4. Delete time log
        $logId = $response->json('data.id');
        $this->deleteJson("/api/v1/tasks/{$this->task->id}/time-logs/{$logId}")
            ->assertStatus(200);
    }

    /** @test */
    public function it_sends_email_notifications_correctly()
    {
        Notification::fake();

        $assignee = User::factory()->create();

        // Assign task to trigger notification
        $this->putJson("/api/v1/tasks/{$this->task->id}", [
            'assigned_to' => $assignee->id,
        ]);

        Notification::assertSentTo(
            $assignee,
            TaskAssignedNotification::class,
            function ($notification, $channels) {
                return in_array('mail', $channels) && in_array('database', $channels);
            }
        );

        // Trigger deadline notification manually to check channels
        $assignee->notify(new TaskDeadlineNotification($this->task, 1));

        Notification::assertSentTo(
            $assignee,
            TaskDeadlineNotification::class,
            function ($notification, $channels) {
                return in_array('mail', $channels) && in_array('database', $channels);
            }
        );
    }

    /** @test */
    public function it_can_manage_sprints_and_associate_tasks()
    {
        // 1. Create Sprint
        $response = $this->postJson("/api/v1/projects/{$this->project->id}/sprints", [
            'name'        => 'Sprint 1',
            'description' => 'First iteration',
            'start_date'  => now()->format('Y-m-d'),
            'end_date'    => now()->addWeeks(2)->format('Y-m-d'),
            'status'      => 'active',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('message', 'Sprint berhasil dibuat');

        $sprintId = $response->json('data.id');

        // 2. Update task with sprint_id
        $taskUpdateResponse = $this->putJson("/api/v1/tasks/{$this->task->id}", [
            'sprint_id' => $sprintId,
        ]);
        $taskUpdateResponse->assertStatus(200)
            ->assertJsonPath('data.sprint_id', $sprintId);

        // 3. Filter tasks by sprint_id
        $filterResponse = $this->getJson("/api/v1/projects/{$this->project->id}/tasks?sprint_id={$sprintId}");
        $filterResponse->assertStatus(200);
        $this->assertCount(1, $filterResponse->json('data'));

        // 4. Update Sprint
        $this->putJson("/api/v1/projects/{$this->project->id}/sprints/{$sprintId}", [
            'status' => 'completed',
        ])->assertStatus(200);

        // 5. Delete Sprint
        $this->deleteJson("/api/v1/projects/{$this->project->id}/sprints/{$sprintId}")
            ->assertStatus(200);

        // Task sprint_id should be set null on cascade
        $this->assertNull($this->task->fresh()->sprint_id);
    }
}
