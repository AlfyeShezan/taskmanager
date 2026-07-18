<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->project = Project::create([
            'name'     => 'Original Project',
            'status'   => 'active',
            'owner_id' => $this->user->id,
        ]);
        
        $this->project->members()->attach($this->user->id, [
            'role'      => 'owner',
            'joined_at' => now(),
        ]);
    }

    public function test_user_can_create_project()
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/v1/projects', [
            'name'        => 'New Project',
            'description' => 'New Description',
            'color'       => '#ff0000',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('projects', ['name' => 'New Project']);
    }

    public function test_user_can_update_project()
    {
        Sanctum::actingAs($this->user);

        $response = $this->putJson("/api/v1/projects/{$this->project->id}", [
            'name' => 'Updated Project Name',
        ]);

        $response->assertStatus(200);
        $this->assertEquals('Updated Project Name', $this->project->fresh()->name);
    }

    public function test_user_can_fetch_projects_list()
    {
        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/v1/projects');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
    }

    public function test_user_can_add_and_remove_project_member()
    {
        Sanctum::actingAs($this->user);
        $collaborator = User::factory()->create();

        // Add member
        $responseAdd = $this->postJson("/api/v1/projects/{$this->project->id}/members", [
            'email' => $collaborator->email,
            'role'  => 'member',
        ]);
        $responseAdd->assertStatus(200);
        $this->assertTrue($this->project->members()->where('user_id', $collaborator->id)->exists());

        // Remove member
        $responseRemove = $this->deleteJson("/api/v1/projects/{$this->project->id}/members/{$collaborator->id}");
        $responseRemove->assertStatus(200);
        $this->assertFalse($this->project->members()->where('user_id', $collaborator->id)->exists());
    }

    public function test_owner_can_delete_project()
    {
        Sanctum::actingAs($this->user);

        $response = $this->deleteJson("/api/v1/projects/{$this->project->id}");

        $response->assertStatus(200);
        $this->assertSoftDeleted($this->project);
    }
}
