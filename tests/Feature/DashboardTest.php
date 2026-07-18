<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DashboardTest extends TestCase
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
            'name'     => 'Project X',
            'status'   => 'active',
            'owner_id' => $this->user->id,
        ]);

        $this->project->members()->attach($this->user->id, [
            'role'      => 'owner',
            'joined_at' => now(),
        ]);

        $this->task = Task::create([
            'title'       => 'Test Task',
            'status'      => 'in_progress',
            'priority'    => 'medium',
            'project_id'  => $this->project->id,
            'created_by'  => $this->user->id,
            'assigned_to' => $this->user->id,
        ]);
    }

    public function test_user_can_fetch_dashboard_index_stats()
    {
        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/v1/dashboard');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'stats' => [
                'total_projects',
                'active_projects',
                'total_tasks',
                'completed_tasks',
                'in_progress',
                'overdue_tasks',
            ],
            'recent_tasks',
            'overdue_tasks',
            'task_by_status',
            'recent_projects',
            'upcoming_deadlines',
        ]);
    }

    public function test_user_can_fetch_dashboard_productivity_metrics()
    {
        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/v1/dashboard/productivity?period=30');

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'period',
            'completed',
            'created',
            'completion_rate',
            'daily_stats',
            'top_performers',
            'user_stats',
        ]);
    }
}
