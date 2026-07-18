<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CommentTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Project $project;
    protected Task $task;
    protected TaskComment $comment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->project = Project::create([
            'name'     => 'Project A',
            'status'   => 'active',
            'owner_id' => $this->user->id,
        ]);

        $this->project->members()->attach($this->user->id, [
            'role'      => 'owner',
            'joined_at' => now(),
        ]);

        $this->task = Task::create([
            'title'      => 'Task A',
            'status'     => 'todo',
            'priority'   => 'medium',
            'project_id' => $this->project->id,
            'created_by' => $this->user->id,
        ]);

        $this->comment = TaskComment::create([
            'content' => 'Original Comment',
            'task_id' => $this->task->id,
            'user_id' => $this->user->id,
        ]);
    }

    public function test_user_can_add_comment()
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson("/api/v1/tasks/{$this->task->id}/comments", [
            'content' => 'This is a new comment',
        ]);

        $response->assertStatus(201);
        $this->assertDatabaseHas('task_comments', ['content' => 'This is a new comment']);
    }

    public function test_user_can_update_own_comment()
    {
        Sanctum::actingAs($this->user);

        $response = $this->putJson("/api/v1/tasks/{$this->task->id}/comments/{$this->comment->id}", [
            'content' => 'Updated Comment Content',
        ]);

        $response->assertStatus(200);
        $this->assertEquals('Updated Comment Content', $this->comment->fresh()->content);
    }

    public function test_user_cannot_update_other_user_comment()
    {
        $otherUser = User::factory()->create();
        Sanctum::actingAs($otherUser);

        $response = $this->putJson("/api/v1/tasks/{$this->task->id}/comments/{$this->comment->id}", [
            'content' => 'Hacked Comment Content',
        ]);

        $response->assertStatus(403);
    }

    public function test_user_can_delete_own_comment()
    {
        Sanctum::actingAs($this->user);

        $response = $this->deleteJson("/api/v1/tasks/{$this->task->id}/comments/{$this->comment->id}");

        $response->assertStatus(200);
        $this->assertSoftDeleted($this->comment);
    }
}
