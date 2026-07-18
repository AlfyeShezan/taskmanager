<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Notifications\TaskAssignedNotification;
use App\Notifications\TaskDeadlineNotification;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TaskController extends Controller
{
    public function index(Request $request, Project $project): JsonResponse
    {
        $query = $project->tasks()->with(['assignee', 'labels', 'creator', 'sprint'])
            ->withCount([
                'comments',
                'checklistItems',
                'checklistItems as completed_checklist_items_count' => function ($q) {
                    $q->where('is_completed', true);
                }
            ]);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('priority')) {
            $query->where('priority', $request->priority);
        }
        if ($request->filled('assigned_to')) {
            $query->where('assigned_to', $request->assigned_to);
        }
        if ($request->filled('search')) {
            $query->where('title', 'like', '%' . $request->search . '%');
        }
        if ($request->filled('sprint_id')) {
            $query->where('sprint_id', $request->sprint_id);
        }
        if ($request->boolean('overdue')) {
            $query->overdue();
        }

        $tasks = $query->orderBy('position')->orderBy('created_at', 'desc')->paginate(20);

        return response()->json([
            'data' => $tasks->map(fn($t) => $this->formatTask($t)),
            'meta' => [
                'total'        => $tasks->total(),
                'current_page' => $tasks->currentPage(),
                'last_page'    => $tasks->lastPage(),
            ],
        ]);
    }

    public function store(Request $request, Project $project): JsonResponse
    {
        $validated = $request->validate([
            'title'           => 'required|string|min:2|max:255',
            'description'     => 'nullable|string|max:5000',
            'status'          => 'sometimes|in:todo,in_progress,review,done',
            'priority'        => 'sometimes|in:low,medium,high,urgent',
            'assigned_to'     => 'nullable|exists:users,id',
            'deadline'        => 'nullable|date',
            'estimated_hours' => 'nullable|numeric|min:0|max:999.99',
            'sprint_id'       => 'nullable|exists:sprints,id',
            'label_ids'       => 'nullable|array',
            'label_ids.*'     => 'exists:task_labels,id',
        ]);

        $position = $project->tasks()->where('status', $validated['status'] ?? 'todo')->max('position') + 1;

        $task = $project->tasks()->create([
            ...$validated,
            'created_by' => $request->user()->id,
            'position'   => $position,
        ]);

        if (!empty($validated['label_ids'])) {
            $task->labels()->sync($validated['label_ids']);
        }

        // Kirim notifikasi jika ada assignee
        if ($task->assigned_to && $task->assigned_to !== $request->user()->id) {
            $task->assignee->notify(new TaskAssignedNotification($task, $request->user()));
        }

        return response()->json([
            'message' => 'Task berhasil dibuat',
            'data'    => $this->formatTask($task->load('assignee', 'labels', 'creator')),
        ], 201);
    }

    public function show(Request $request, Project $project, Task $task): JsonResponse
    {
        $task->load(['assignee', 'labels', 'creator', 'comments.user', 'comments.replies.user', 'attachments.uploader', 'sprint', 'checklistItems', 'dependencies', 'customFieldValues']);

        return response()->json(['data' => $this->formatTaskDetail($task, $project)]);
    }

    public function update(Request $request, Project $project, Task $task): JsonResponse
    {
        $validated = $request->validate([
            'title'           => 'sometimes|required|string|min:2|max:255',
            'description'     => 'nullable|string|max:5000',
            'status'          => 'sometimes|required|in:todo,in_progress,review,done',
            'priority'        => 'sometimes|required|in:low,medium,high,urgent',
            'assigned_to'     => 'nullable|exists:users,id',
            'deadline'        => 'nullable|date',
            'estimated_hours' => 'nullable|numeric|min:0|max:999.99',
            'actual_hours'    => 'nullable|numeric|min:0|max:999.99',
            'position'        => 'sometimes|required|integer|min:0',
            'sprint_id'       => 'nullable|exists:sprints,id',
            'label_ids'       => 'nullable|array',
            'label_ids.*'     => 'exists:task_labels,id',
        ]);

        $oldAssignee = $task->assigned_to;

        if (isset($validated['status']) && $validated['status'] === 'done' && $task->status !== 'done') {
            $uncompleted = $task->dependencies()->where('status', '!=', 'done')->pluck('title');
            if ($uncompleted->isNotEmpty()) {
                return response()->json([
                    'message' => 'Tidak bisa menyelesaikan tugas. Tugas prasyarat berikut belum selesai: ' . $uncompleted->implode(', '),
                ], 422);
            }
            $validated['completed_at'] = now();
        } elseif (isset($validated['status']) && $validated['status'] !== 'done') {
            $validated['completed_at'] = null;
        }

        $task->update($validated);

        if (isset($validated['label_ids'])) {
            $task->labels()->sync($validated['label_ids']);
        }

        // Notifikasi jika assignee berubah
        if (isset($validated['assigned_to']) && $validated['assigned_to'] !== $oldAssignee
            && $validated['assigned_to'] !== $request->user()->id) {
            $task->assignee->notify(new TaskAssignedNotification($task, $request->user()));
        }

        return response()->json([
            'message' => 'Task berhasil diperbarui',
            'data'    => $this->formatTask($task->fresh()->load('assignee', 'labels', 'creator', 'sprint')),
        ]);
    }

    public function updatePosition(Request $request, Project $project): JsonResponse
    {
        $validated = $request->validate([
            'tasks'           => 'required|array',
            'tasks.*.id'      => 'required|exists:tasks,id',
            'tasks.*.status'  => 'required|in:todo,in_progress,review,done',
            'tasks.*.position'=> 'required|integer|min:0',
        ]);

        foreach ($validated['tasks'] as $taskData) {
            if ($taskData['status'] === 'done') {
                $t = Task::find($taskData['id']);
                if ($t && $t->status !== 'done') {
                    $uncompleted = $t->dependencies()->where('status', '!=', 'done')->pluck('title');
                    if ($uncompleted->isNotEmpty()) {
                        return response()->json([
                            'message' => "Tidak bisa menyelesaikan '{$t->title}'. Tugas prasyarat berikut belum selesai: " . $uncompleted->implode(', '),
                        ], 422);
                    }
                }
            }
            Task::where('id', $taskData['id'])->where('project_id', $project->id)->update([
                'status'   => $taskData['status'],
                'position' => $taskData['position'],
            ]);
        }

        return response()->json(['message' => 'Posisi task berhasil diperbarui']);
    }

    public function destroy(Request $request, Project $project, Task $task): JsonResponse
    {
        $task->delete();

        return response()->json(['message' => 'Task berhasil dihapus']);
    }

    private function formatTask(Task $task): array
    {
        return [
            'id'             => $task->id,
            'checklist_stats' => [
                'total'     => (int) ($task->checklist_items_count ?? $task->checklistItems()->count()),
                'completed' => (int) ($task->completed_checklist_items_count ?? $task->checklistItems()->where('is_completed', true)->count()),
            ],
            'title'          => $task->title,
            'description'    => $task->description,
            'status'         => $task->status,
            'priority'       => $task->priority,
            'priority_color' => $task->priority_color,
            'deadline'       => $task->deadline?->format('Y-m-d'),
            'is_overdue'     => $task->isOverdue(),
            'position'       => $task->position,
            'estimated_hours'=> $task->estimated_hours,
            'actual_hours'   => $task->actual_hours,
            'completed_at'   => $task->completed_at,
            'comments_count' => $task->comments_count ?? 0,
            'project_id'     => $task->project_id,
            'sprint_id'      => $task->sprint_id,
            'sprint'         => $task->sprint ? [
                'id'   => $task->sprint->id,
                'name' => $task->sprint->name,
            ] : null,
            'assignee'       => $task->assignee ? [
                'id'         => $task->assignee->id,
                'name'       => $task->assignee->name,
                'avatar_url' => $task->assignee->avatar_url,
            ] : null,
            'creator'        => $task->creator ? [
                'id'   => $task->creator->id,
                'name' => $task->creator->name,
            ] : null,
            'labels'         => $task->labels->map(fn($l) => [
                'id'    => $l->id,
                'name'  => $l->name,
                'color' => $l->color,
            ]),
            'created_at'     => $task->created_at,
            'updated_at'     => $task->updated_at,
        ];
    }

    public function toggleWatch(Request $request, Project $project, Task $task): JsonResponse
    {
        $user = $request->user();
        if ($task->watchers()->where('users.id', $user->id)->exists()) {
            $task->watchers()->detach($user->id);
            $isWatching = false;
        } else {
            $task->watchers()->attach($user->id);
            $isWatching = true;
        }

        return response()->json([
            'message' => $isWatching ? 'Mengikuti tugas ini.' : 'Batal mengikuti tugas ini.',
            'is_watching' => $isWatching,
        ]);
    }

    private function formatTaskDetail(Task $task, Project $project): array
    {
        $base = $this->formatTask($task);
        
        $user = request()->user();
        $base['is_watching'] = $user ? $task->watchers()->where('users.id', $user->id)->exists() : false;
        
        $base['dependencies'] = $task->dependencies->map(fn($d) => [
            'id'     => $d->id,
            'title'  => $d->title,
            'status' => $d->status,
        ]);

        $projectFields = $project->customFields;
        $values = $task->customFieldValues->keyBy('field_id');
        $base['custom_fields'] = $projectFields->map(fn($f) => [
            'id'      => $f->id,
            'name'    => $f->name,
            'type'    => $f->type,
            'options' => $f->options,
            'value'   => $values->get($f->id)?->value,
        ]);

        $base['checklist_items'] = $task->checklistItems->map(fn($item) => [
            'id'           => $item->id,
            'title'        => $item->title,
            'is_completed' => (bool) $item->is_completed,
            'position'     => (int) $item->position,
            'created_at'   => $item->created_at,
        ]);
        $base['comments'] = $task->comments->map(fn($c) => [
            'id'         => $c->id,
            'content'    => $c->content,
            'created_at' => $c->created_at,
            'user'       => [
                'id'         => $c->user->id,
                'name'       => $c->user->name,
                'avatar_url' => $c->user->avatar_url,
            ],
            'replies'    => $c->replies->map(fn($r) => [
                'id'         => $r->id,
                'content'    => $r->content,
                'created_at' => $r->created_at,
                'user'       => [
                    'id'         => $r->user->id,
                    'name'       => $r->user->name,
                    'avatar_url' => $r->user->avatar_url,
                ],
            ]),
        ]);
        $base['attachments'] = $task->attachments->map(fn($a) => [
            'id'             => $a->id,
            'filename'       => $a->filename,
            'url'            => $a->url,
            'mime_type'      => $a->mime_type,
            'formatted_size' => $a->formatted_size,
            'uploader'       => $a->uploader->name,
            'created_at'     => $a->created_at,
        ]);
        return $base;
    }
}
