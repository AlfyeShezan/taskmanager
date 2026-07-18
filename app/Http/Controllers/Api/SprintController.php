<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Sprint;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SprintController extends Controller
{
    public function index(Project $project): JsonResponse
    {
        $sprints = $project->sprints()->orderBy('created_at', 'desc')->get();

        return response()->json([
            'data' => $sprints->map(fn($s) => $this->formatSprint($s)),
        ]);
    }

    public function store(Request $request, Project $project): JsonResponse
    {
        $validated = $request->validate([
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_date'  => 'nullable|date',
            'end_date'    => 'nullable|date|after_or_equal:start_date',
            'status'      => 'sometimes|in:planned,active,completed',
        ]);

        $sprint = $project->sprints()->create($validated);

        return response()->json([
            'message' => 'Sprint berhasil dibuat',
            'data'    => $this->formatSprint($sprint),
        ], 201);
    }

    public function show(Project $project, Sprint $sprint): JsonResponse
    {
        if ($sprint->project_id !== $project->id) {
            return response()->json(['message' => 'Sprint tidak ditemukan di proyek ini'], 404);
        }

        $sprint->load(['tasks.assignee', 'tasks.labels', 'tasks.creator']);

        return response()->json([
            'data' => $this->formatSprintDetail($sprint),
        ]);
    }

    public function update(Request $request, Project $project, Sprint $sprint): JsonResponse
    {
        if ($sprint->project_id !== $project->id) {
            return response()->json(['message' => 'Sprint tidak ditemukan di proyek ini'], 404);
        }

        $validated = $request->validate([
            'name'        => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'start_date'  => 'nullable|date',
            'end_date'    => 'nullable|date|after_or_equal:start_date',
            'status'      => 'sometimes|in:planned,active,completed',
        ]);

        $sprint->update($validated);

        return response()->json([
            'message' => 'Sprint berhasil diperbarui',
            'data'    => $this->formatSprint($sprint),
        ]);
    }

    public function destroy(Project $project, Sprint $sprint): JsonResponse
    {
        if ($sprint->project_id !== $project->id) {
            return response()->json(['message' => 'Sprint tidak ditemukan di proyek ini'], 404);
        }

        $sprint->delete();

        return response()->json(['message' => 'Sprint berhasil dihapus']);
    }

    private function formatSprint(Sprint $sprint): array
    {
        return [
            'id'          => $sprint->id,
            'name'        => $sprint->name,
            'description' => $sprint->description,
            'start_date'  => $sprint->start_date?->format('Y-m-d'),
            'end_date'    => $sprint->end_date?->format('Y-m-d'),
            'status'      => $sprint->status,
            'project_id'  => $sprint->project_id,
            'created_at'  => $sprint->created_at,
            'updated_at'  => $sprint->updated_at,
        ];
    }

    private function formatSprintDetail(Sprint $sprint): array
    {
        $base = $this->formatSprint($sprint);
        
        $base['tasks'] = $sprint->tasks->map(fn($task) => [
            'id'             => $task->id,
            'title'          => $task->title,
            'description'    => $task->description,
            'status'         => $task->status,
            'priority'       => $task->priority,
            'priority_color' => $task->priority_color,
            'deadline'       => $task->deadline?->format('Y-m-d'),
            'is_overdue'     => $task->isOverdue(),
            'estimated_hours'=> $task->estimated_hours,
            'actual_hours'   => $task->actual_hours,
            'assignee'       => $task->assignee ? [
                'id'   => $task->assignee->id,
                'name' => $task->assignee->name,
            ] : null,
            'labels'         => $task->labels->map(fn($l) => [
                'id'    => $l->id,
                'name'  => $l->name,
                'color' => $l->color,
            ]),
        ]);

        return $base;
    }
}
