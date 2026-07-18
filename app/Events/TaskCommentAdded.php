<?php

namespace App\Events;

use App\Models\TaskComment;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class TaskCommentAdded implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly TaskComment $comment) {}

    public function broadcastOn(): array
    {
        return [
            new Channel('task.' . $this->comment->task_id),
        ];
    }

    public function broadcastAs(): string
    {
        return 'comment.added';
    }

    public function broadcastWith(): array
    {
        return [
            'comment' => [
                'id'         => $this->comment->id,
                'content'    => $this->comment->content,
                'created_at' => $this->comment->created_at,
                'user'       => [
                    'id'         => $this->comment->user->id,
                    'name'       => $this->comment->user->name,
                    'avatar_url' => $this->comment->user->avatar_url,
                ],
            ],
        ];
    }
}
