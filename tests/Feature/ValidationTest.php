<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ValidationTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Project $project;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->project = Project::create([
            'name'     => 'Validation Project',
            'owner_id' => $this->user->id,
        ]);
    }

    public function test_rejects_registration_with_short_name_or_password()
    {
        $response = $this->postJson('/api/v1/auth/register', [
            'name'                  => 'A',
            'email'                 => 'invalid-email',
            'password'              => '123',
            'password_confirmation' => '123',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['name', 'email', 'password']);
    }

    public function test_rejects_project_creation_with_invalid_hex_color()
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson('/api/v1/projects', [
            'name'  => 'Test Project',
            'color' => '#INVALID',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['color']);
    }

    public function test_rejects_task_creation_with_invalid_priority()
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson("/api/v1/projects/{$this->project->id}/tasks", [
            'title'    => 'Valid Title',
            'priority' => 'ultra_high',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['priority']);
    }

    public function test_rejects_label_creation_with_invalid_color_format()
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson("/api/v1/projects/{$this->project->id}/labels", [
            'name'  => 'Bug',
            'color' => 'red',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['color']);
    }
}
