<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SpotlightAndTimerTest extends TestCase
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
            'name'     => 'Timer Project',
            'owner_id' => $this->user->id,
        ]);
        $this->task = Task::create([
            'title'       => 'Test Timer Task',
            'deadline'    => now()->addHours(5),
            'assigned_to' => $this->user->id,
            'project_id'  => $this->project->id,
            'created_by'  => $this->user->id,
        ]);
    }

    public function test_can_run_check_deadlines_command()
    {
        Artisan::call('tasks:check-deadlines');

        $this->assertDatabaseHas('notifications', [
            'notifiable_id' => $this->user->id,
        ]);
    }

    public function test_can_trigger_check_deadlines_via_api()
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/v1/notifications/check-deadlines');

        $response->assertStatus(200);
    }

    public function test_can_start_and_stop_timer()
    {
        Sanctum::actingAs($this->user);

        $startResp = $this->postJson("/api/v1/tasks/{$this->task->id}/time-logs/start");
        $startResp->assertStatus(201);

        $stopResp = $this->postJson("/api/v1/tasks/{$this->task->id}/time-logs/stop", [
            'description' => 'Worked on spotlight features',
        ]);
        $stopResp->assertStatus(200);

        $this->assertDatabaseHas('task_time_logs', [
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
        ]);
    }
}
