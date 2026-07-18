<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class ProjectController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        $query = Project::with(['owner', 'members'])
            ->withCount('tasks')
            ->where(function ($q) use ($user) {
                $q->where('owner_id', $user->id)
                  ->orWhereHas('members', fn($m) => $m->where('user_id', $user->id));
            });

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $query->where('name', 'like', '%' . $request->search . '%');
        }

        $projects = $query->latest()->paginate(12);

        return response()->json([
            'data' => $projects->map(fn($p) => $this->formatProject($p)),
            'meta' => [
                'total'        => $projects->total(),
                'current_page' => $projects->currentPage(),
                'last_page'    => $projects->lastPage(),
            ],
        ]);
    }

    public function templates(Request $request): JsonResponse
    {
        $templates = Project::where('is_template', true)->get();
        return response()->json(['data' => $templates->map(fn($p) => $this->formatProject($p))]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|min:2|max:255',
            'description' => 'nullable|string|max:2000',
            'color'       => ['nullable', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/'],
            'deadline'    => 'nullable|date|after_or_equal:today',
            'is_template' => 'nullable|boolean',
            'template_id' => 'nullable|exists:projects,id',
        ]);

        $project = Project::create([
            'name'        => $validated['name'],
            'description' => $validated['description'] ?? null,
            'color'       => $validated['color'] ?? '#3b82f6',
            'deadline'    => $validated['deadline'] ?? null,
            'is_template' => $validated['is_template'] ?? false,
            'owner_id'    => $request->user()->id,
        ]);

        // Owner sebagai member dengan role owner
        $project->members()->attach($request->user()->id, [
            'role'      => 'owner',
            'joined_at' => now(),
        ]);

        // Clone from template if template_id is provided
        if (!empty($validated['template_id'])) {
            $template = Project::with(['tasks', 'customFields'])->find($validated['template_id']);
            if ($template) {
                // Clone tasks
                foreach ($template->tasks as $t) {
                    Task::create([
                        'title'           => $t->title,
                        'description'     => $t->description,
                        'status'          => 'todo',
                        'priority'        => $t->priority,
                        'estimated_hours' => $t->estimated_hours,
                        'project_id'      => $project->id,
                        'created_by'      => $request->user()->id,
                    ]);
                }
                // Clone custom fields
                foreach ($template->customFields as $cf) {
                    $project->customFields()->create([
                        'name'    => $cf->name,
                        'type'    => $cf->type,
                        'options' => $cf->options,
                    ]);
                }
            }
        }

        return response()->json([
            'message' => 'Project berhasil dibuat',
            'data'    => $this->formatProject($project->load('owner', 'members', 'customFields')),
        ], 201);
    }

    public function show(Request $request, Project $project): JsonResponse
    {
        $this->authorizeProjectAccess($request->user(), $project);

        $project->load(['owner', 'members', 'tasks.assignee', 'labels', 'customFields'])
                ->loadCount('tasks');

        return response()->json(['data' => $this->formatProject($project)]);
    }

    public function update(Request $request, Project $project): JsonResponse
    {
        $this->authorizeProjectManage($request->user(), $project);

        $validated = $request->validate([
            'name'        => 'sometimes|required|string|min:2|max:255',
            'description' => 'nullable|string|max:2000',
            'color'       => ['nullable', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/'],
            'status'      => 'sometimes|required|in:active,archived,completed',
            'deadline'    => 'nullable|date',
        ]);

        $project->update($validated);

        return response()->json([
            'message' => 'Project berhasil diperbarui',
            'data'    => $this->formatProject($project->fresh()->load('owner', 'members')),
        ]);
    }

    public function destroy(Request $request, Project $project): JsonResponse
    {
        $this->authorizeProjectOwner($request->user(), $project);

        $project->delete();

        return response()->json(['message' => 'Project berhasil dihapus']);
    }

    public function addMember(Request $request, Project $project): JsonResponse
    {
        $this->authorizeProjectManage($request->user(), $project);

        $validated = $request->validate([
            'email' => 'required|email|exists:users,email',
            'role'  => 'required|in:manager,member,viewer',
        ]);

        $user = User::where('email', $validated['email'])->first();

        if ($project->members()->where('user_id', $user->id)->exists()) {
            return response()->json(['message' => 'User sudah menjadi anggota project ini'], 422);
        }

        $project->members()->attach($user->id, [
            'role'      => $validated['role'],
            'joined_at' => now(),
        ]);

        return response()->json([
            'message' => 'Anggota berhasil ditambahkan',
            'data'    => [
                'id'         => $user->id,
                'name'       => $user->name,
                'email'      => $user->email,
                'avatar_url' => $user->avatar_url,
                'role'       => $validated['role'],
            ],
        ]);
    }

    public function removeMember(Request $request, Project $project, User $user): JsonResponse
    {
        $this->authorizeProjectManage($request->user(), $project);

        if ($project->owner_id === $user->id) {
            return response()->json(['message' => 'Tidak bisa menghapus owner dari project'], 422);
        }

        $project->members()->detach($user->id);

        return response()->json(['message' => 'Anggota berhasil dihapus']);
    }

    public function kanban(Request $request, Project $project): JsonResponse
    {
        $this->authorizeProjectAccess($request->user(), $project);

        $statuses = ['todo', 'in_progress', 'review', 'done'];
        $board = [];

        foreach ($statuses as $status) {
            $tasks = $project->tasks()
                ->where('status', $status)
                ->with(['assignee', 'labels', 'creator'])
                ->withCount([
                    'comments',
                    'checklistItems',
                    'checklistItems as completed_checklist_items_count' => function ($q) {
                        $q->where('is_completed', true);
                    }
                ])
                ->orderBy('position')
                ->get();

            $board[$status] = $tasks->map(fn($t) => $this->formatTask($t));
        }

        return response()->json(['data' => $board]);
    }

    private function formatProject(Project $project): array
    {
        return [
            'id'          => $project->id,
            'name'        => $project->name,
            'description' => $project->description,
            'color'       => $project->color,
            'status'      => $project->status,
            'is_template' => (bool) $project->is_template,
            'deadline'    => $project->deadline?->format('Y-m-d'),
            'is_overdue'  => $project->isOverdue(),
            'progress'    => $project->progress,
            'tasks_count' => $project->tasks_count ?? $project->tasks()->count(),
            'owner'       => $project->owner ? [
                'id'         => $project->owner->id,
                'name'       => $project->owner->name,
                'avatar_url' => $project->owner->avatar_url,
            ] : null,
            'members'     => $project->members->map(fn($m) => [
                'id'         => $m->id,
                'name'       => $m->name,
                'email'      => $m->email,
                'avatar_url' => $m->avatar_url,
                'role'       => $m->pivot->role,
            ]),
            'custom_fields'=> $project->customFields->map(fn($f) => [
                'id'      => $f->id,
                'name'    => $f->name,
                'type'    => $f->type,
                'options' => $f->options,
            ]),
            'created_at'  => $project->created_at,
        ];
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
            'comments_count' => $task->comments_count ?? 0,
            'assignee'       => $task->assignee ? [
                'id'         => $task->assignee->id,
                'name'       => $task->assignee->name,
                'avatar_url' => $task->assignee->avatar_url,
            ] : null,
            'labels'         => $task->labels->map(fn($l) => [
                'id'    => $l->id,
                'name'  => $l->name,
                'color' => $l->color,
            ]),
        ];
    }

    private function authorizeProjectAccess(User $user, Project $project): void
    {
        $isMember = $project->members()->where('user_id', $user->id)->exists();
        $isOwner = $project->owner_id === $user->id;
        $isAdmin = $user->hasRole('admin');

        if (!$isMember && !$isOwner && !$isAdmin) {
            abort(403, 'Anda tidak memiliki akses ke project ini');
        }
    }

    private function authorizeProjectManage(User $user, Project $project): void
    {
        $isOwner = $project->owner_id === $user->id;
        $isManager = $project->members()
            ->where('user_id', $user->id)
            ->wherePivot('role', 'manager')
            ->exists();
        $isAdmin = $user->hasRole('admin');

        if (!$isOwner && !$isManager && !$isAdmin) {
            abort(403, 'Anda tidak memiliki izin untuk mengelola project ini');
        }
    }

    private function authorizeProjectOwner(User $user, Project $project): void
    {
        if ($project->owner_id !== $user->id && !$user->hasRole('admin')) {
            abort(403, 'Hanya owner yang bisa menghapus project');
        }
    }
}
