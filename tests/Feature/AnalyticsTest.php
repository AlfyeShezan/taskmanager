<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected User $otherUser;
    protected Project $project;
    protected Sprint $sprint;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->otherUser = User::factory()->create();
        $this->project = Project::create([
            'name'        => 'Test Analytics Project',
            'description' => 'Test Project Description',
            'status'      => 'active',
            'owner_id'    => $this->user->id,
        ]);

        $this->sprint = Sprint::create([
            'project_id' => $this->project->id,
            'name'       => 'Sprint 1',
            'start_date' => today()->format('Y-m-d'),
            'end_date'   => today()->addDays(7)->format('Y-m-d'),
            'status'     => 'active',
        ]);

        Task::create([
            'title'           => 'Analytics Task 1',
            'status'          => 'todo',
            'priority'        => 'medium',
            'project_id'      => $this->project->id,
            'sprint_id'       => $this->sprint->id,
            'created_by'      => $this->user->id,
            'estimated_hours' => 5,
        ]);

        Task::create([
            'title'           => 'Analytics Task 2',
            'status'          => 'done',
            'priority'        => 'high',
            'project_id'      => $this->project->id,
            'sprint_id'       => $this->sprint->id,
            'created_by'      => $this->user->id,
            'completed_at'    => today(),
            'estimated_hours' => 3,
        ]);
    }

    public function test_it_returns_project_analytics_for_authorized_users()
    {
        Sanctum::actingAs($this->user);

        $response = $this->getJson("/api/v1/projects/{$this->project->id}/analytics?sprint_id={$this->sprint->id}");

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    'sprint' => [
                        'id',
                        'name',
                        'start_date',
                        'end_date',
                        'status',
                    ],
                    'sprints_list',
                    'burndown_chart' => [
                        'labels',
                        'ideal_tasks',
                        'actual_tasks',
                        'ideal_hours',
                        'actual_hours',
                    ],
                    'status_distribution' => [
                        'todo',
                        'in_progress',
                        'review',
                        'done',
                    ],
                    'team_productivity',
                ]
            ])
            ->assertJsonPath('data.status_distribution.todo', 1)
            ->assertJsonPath('data.status_distribution.done', 1);
    }

    public function test_it_denies_access_to_unauthorized_users()
    {
        Sanctum::actingAs($this->otherUser);

        $response = $this->getJson("/api/v1/projects/{$this->project->id}/analytics");

        $response->assertStatus(403);
    }
}
