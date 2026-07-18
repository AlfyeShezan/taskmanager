<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskComment;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TaskCommentController extends Controller
{
    public function store(Request $request, Task $task): JsonResponse
    {
        $validated = $request->validate([
            'content'   => 'required|string|max:2000',
            'parent_id' => 'nullable|exists:task_comments,id',
        ]);

        $comment = TaskComment::create([
            'content'   => $validated['content'],
            'task_id'   => $task->id,
            'user_id'   => $request->user()->id,
            'parent_id' => $validated['parent_id'] ?? null,
        ]);

        $comment->load('user', 'replies.user');

        // Notification Dispatching
        $notifiedUserIds = [$request->user()->id]; // Exclude commenter
        
        // Parse Mentions
        preg_match_all('/@([a-zA-Z0-9\s]+)/', $validated['content'], $matches);
        if (!empty($matches[1])) {
            $projectMembers = collect([$task->project->owner])
                ->concat($task->project->members)
                ->unique('id');
                
            foreach ($matches[1] as $mentionName) {
                $mentionName = trim($mentionName);
                $matchedMember = $projectMembers->first(function($member) use ($mentionName) {
                    return strtolower($member->name) === strtolower($mentionName)
                        || strtolower(str_replace(' ', '', $member->name)) === strtolower(str_replace(' ', '', $mentionName));
                });
                
                if ($matchedMember && !in_array($matchedMember->id, $notifiedUserIds)) {
                    $matchedMember->notify(new \App\Notifications\TaskMentionNotification($task, $request->user(), $validated['content']));
                    $notifiedUserIds[] = $matchedMember->id;
                }
            }
        }
        
        // Notify Watchers
        $watchers = $task->watchers()->whereNotIn('users.id', $notifiedUserIds)->get();
        foreach ($watchers as $watcher) {
            $watcher->notify(new \App\Notifications\TaskCommentNotification($task, $request->user(), $validated['content']));
        }

        return response()->json([
            'message' => 'Komentar berhasil ditambahkan',
            'data'    => $this->formatComment($comment),
        ], 201);
    }

    public function update(Request $request, Task $task, TaskComment $comment): JsonResponse
    {
        if ($comment->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Tidak bisa mengedit komentar orang lain'], 403);
        }

        $validated = $request->validate(['content' => 'required|string|max:2000']);
        $comment->update($validated);

        return response()->json([
            'message' => 'Komentar berhasil diperbarui',
            'data'    => $this->formatComment($comment->load('user')),
        ]);
    }

    public function destroy(Request $request, Task $task, TaskComment $comment): JsonResponse
    {
        if ($comment->user_id !== $request->user()->id && !$request->user()->hasRole('admin')) {
            return response()->json(['message' => 'Tidak bisa menghapus komentar ini'], 403);
        }

        $comment->delete();

        return response()->json(['message' => 'Komentar berhasil dihapus']);
    }

    private function formatComment(TaskComment $comment): array
    {
        return [
            'id'         => $comment->id,
            'content'    => $comment->content,
            'parent_id'  => $comment->parent_id,
            'created_at' => $comment->created_at,
            'updated_at' => $comment->updated_at,
            'user'       => [
                'id'         => $comment->user->id,
                'name'       => $comment->user->name,
                'avatar_url' => $comment->user->avatar_url,
            ],
            'replies'    => $comment->replies->map(fn($r) => [
                'id'         => $r->id,
                'content'    => $r->content,
                'created_at' => $r->created_at,
                'user'       => [
                    'id'         => $r->user->id,
                    'name'       => $r->user->name,
                    'avatar_url' => $r->user->avatar_url,
                ],
            ]),
        ];
    }
}
