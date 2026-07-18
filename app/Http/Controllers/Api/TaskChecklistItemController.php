<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskChecklistItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskChecklistItemController extends Controller
{
    public function index(Task $task): JsonResponse
    {
        $items = $task->checklistItems()->orderBy('position')->orderBy('created_at')->get();

        return response()->json([
            'data' => $items
        ]);
    }

    public function store(Request $request, Task $task): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
        ]);

        $maxPosition = $task->checklistItems()->max('position') ?? 0;

        $item = $task->checklistItems()->create([
            'title'        => $validated['title'],
            'is_completed' => false,
            'position'     => $maxPosition + 1,
        ]);

        return response()->json([
            'message' => 'Checklist berhasil dibuat',
            'data'    => $item,
        ], 201);
    }

    public function update(Request $request, Task $task, TaskChecklistItem $checklistItem): JsonResponse
    {
        if ($checklistItem->task_id !== $task->id) {
            return response()->json(['message' => 'Checklist tidak valid untuk task ini.'], 400);
        }

        $validated = $request->validate([
            'title'        => 'sometimes|required|string|max:255',
            'is_completed' => 'sometimes|required|boolean',
            'position'     => 'sometimes|required|integer',
        ]);

        $checklistItem->update($validated);

        return response()->json([
            'message' => 'Checklist berhasil diperbarui',
            'data'    => $checklistItem,
        ]);
    }

    public function destroy(Task $task, TaskChecklistItem $checklistItem): JsonResponse
    {
        if ($checklistItem->task_id !== $task->id) {
            return response()->json(['message' => 'Checklist tidak valid untuk task ini.'], 400);
        }

        $checklistItem->delete();

        return response()->json([
            'message' => 'Checklist berhasil dihapus',
        ]);
    }

    public function convertToTask(Request $request, Task $task, TaskChecklistItem $checklistItem): JsonResponse
    {
        if ($checklistItem->task_id !== $task->id) {
            return response()->json(['message' => 'Checklist tidak valid untuk task ini.'], 400);
        }

        // Create new standalone task in same project
        $newTask = Task::create([
            'title'       => $checklistItem->title,
            'status'      => 'todo',
            'priority'    => 'medium',
            'project_id'  => $task->project_id,
            'created_by'  => $request->user()->id,
            'description' => "Dikonversi dari subtask checklist di task: #{$task->id} - {$task->title}",
        ]);

        // Delete the checklist item
        $checklistItem->delete();

        return response()->json([
            'message' => 'Checklist berhasil dikonversi menjadi task baru',
            'data'    => $newTask,
        ], 201);
    }
}
