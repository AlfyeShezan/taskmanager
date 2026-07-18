<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdvancedFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
    }

    public function test_user_can_create_template_project()
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/v1/projects', [
            'name'        => 'Master Software Template',
            'description' => 'Template for agile software releases',
            'is_template' => true,
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('projects', [
            'name'        => 'Master Software Template',
            'is_template' => true,
        ]);
    }

    public function test_user_can_fetch_templates()
    {
        Sanctum::actingAs($this->user);

        Project::create([
            'name'        => 'Template 1',
            'is_template' => true,
            'owner_id'    => $this->user->id,
        ]);

        $response = $this->getJson('/api/v1/projects/templates');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
    }

    public function test_user_can_create_project_from_template()
    {
        Sanctum::actingAs($this->user);

        $template = Project::create([
            'name'        => 'Template Base',
            'is_template' => true,
            'owner_id'    => $this->user->id,
        ]);

        Task::create([
            'title'      => 'Template Task 1',
            'project_id' => $template->id,
            'created_by' => $this->user->id,
        ]);

        $response = $this->postJson('/api/v1/projects', [
            'name'        => 'New Cloned Project',
            'template_id' => $template->id,
        ]);

        $response->assertStatus(201);
        $newProjectId = $response->json('data.id');

        $this->assertDatabaseHas('tasks', [
            'title'      => 'Template Task 1',
            'project_id' => $newProjectId,
        ]);
    }
}
