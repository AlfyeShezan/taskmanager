<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected DatabaseNotification $notification;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();

        // Create a mock database notification
        $this->user->notifications()->create([
            'id'      => '11111111-1111-1111-1111-111111111111',
            'type'    => 'App\Notifications\TaskMentionNotification',
            'data'    => [
                'task_id'      => 1,
                'task_title'   => 'Test Task',
                'sender_name'  => 'Sender User',
                'message'      => 'Hello @username',
            ],
            'read_at' => null,
        ]);

        $this->notification = $this->user->unreadNotifications()->first();
    }

    public function test_user_can_fetch_notifications()
    {
        Sanctum::actingAs($this->user);

        $response = $this->getJson('/api/v1/notifications');

        $response->assertStatus(200);
        $response->assertJsonCount(1, 'data');
    }

    public function test_user_can_mark_notification_as_read()
    {
        Sanctum::actingAs($this->user);

        $response = $this->postJson("/api/v1/notifications/{$this->notification->id}/read");

        $response->assertStatus(200);
        $this->assertNotNull($this->notification->fresh()->read_at);
    }

    public function test_user_can_mark_all_notifications_as_read()
    {
        Sanctum::actingAs($this->user);

        // Add one more unread notification
        $this->user->notifications()->create([
            'id'      => '22222222-2222-2222-2222-222222222222',
            'type'    => 'App\Notifications\TaskCommentNotification',
            'data'    => [
                'task_id'     => 1,
                'task_title'  => 'Test Task',
                'sender_name' => 'Sender User',
                'message'     => 'Comment added',
            ],
            'read_at' => null,
        ]);

        $this->assertEquals(2, $this->user->unreadNotifications()->count());

        $response = $this->postJson('/api/v1/notifications/read-all');

        $response->assertStatus(200);
        $this->assertEquals(0, $this->user->unreadNotifications()->count());
    }

    public function test_user_can_delete_notification()
    {
        Sanctum::actingAs($this->user);

        $response = $this->deleteJson("/api/v1/notifications/{$this->notification->id}");

        $response->assertStatus(200);
        $this->assertDatabaseMissing('notifications', ['id' => $this->notification->id]);
    }
}
