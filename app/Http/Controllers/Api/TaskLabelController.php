<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskLabel;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TaskLabelController extends Controller
{
    public function index(Request $request, Project $project): JsonResponse
    {
        $labels = $project->labels;
        return response()->json(['data' => $labels]);
    }

    public function store(Request $request, Project $project): JsonResponse
    {
        $validated = $request->validate([
            'name'  => 'required|string|min:1|max:50',
            'color' => ['required', 'string', 'regex:/^#([a-fA-F0-9]{6}|[a-fA-F0-9]{3})$/'],
        ]);

        $label = $project->labels()->create($validated);

        return response()->json([
            'message' => 'Label berhasil dibuat',
            'data'    => $label,
        ], 201);
    }

    public function destroy(Request $request, Project $project, TaskLabel $label): JsonResponse
    {
        $label->delete();
        return response()->json(['message' => 'Label berhasil dihapus']);
    }

    public function attachLabel(Request $request, Task $task): JsonResponse
    {
        $validated = $request->validate([
            'label_id' => 'required|exists:task_labels,id',
        ]);

        $task->labels()->syncWithoutDetaching([$validated['label_id']]);

        return response()->json([
            'message' => 'Label berhasil dipasang',
            'data'    => $task->load('labels')->labels,
        ]);
    }

    public function detachLabel(Request $request, Task $task, TaskLabel $label): JsonResponse
    {
        $task->labels()->detach($label->id);

        return response()->json([
            'message' => 'Label berhasil dilepas',
            'data'    => $task->load('labels')->labels,
        ]);
    }
}
