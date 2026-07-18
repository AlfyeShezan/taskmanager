<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskDependencyController extends Controller
{
    public function store(Request $request, Task $task): JsonResponse
    {
        $request->validate([
            'depends_on_task_id' => 'required|exists:tasks,id',
        ]);

        $dependsOnTaskId = $request->input('depends_on_task_id');

        if ($task->id === (int) $dependsOnTaskId) {
            return response()->json([
                'message' => 'Tugas tidak bisa bergantung pada dirinya sendiri.',
            ], 422);
        }

        $dependsOnTask = Task::findOrFail($dependsOnTaskId);

        if ($task->project_id !== $dependsOnTask->project_id) {
            return response()->json([
                'message' => 'Tugas penentu harus berada di proyek yang sama.',
            ], 422);
        }

        // Avoid duplicate dependency
        if ($task->dependencies()->where('depends_on_task_id', $dependsOnTaskId)->exists()) {
            return response()->json([
                'message' => 'Ketergantungan tugas sudah didaftarkan.',
            ], 422);
        }

        $task->dependencies()->attach($dependsOnTaskId);

        return response()->json([
            'message' => 'Ketergantungan tugas berhasil ditambahkan.',
            'data'    => $task->dependencies()->get(),
        ], 201);
    }

    public function destroy(Task $task, $dependencyId): JsonResponse
    {
        $task->dependencies()->detach($dependencyId);

        return response()->json([
            'message' => 'Ketergantungan tugas berhasil dihapus.',
            'data'    => $task->dependencies()->get(),
        ]);
    }
}
