<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\TaskTimeLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TaskTimeLogController extends Controller
{
    public function index(Task $task): JsonResponse
    {
        $logs = $task->timeLogs()
            ->with('user:id,name,avatar')
            ->orderBy('date', 'desc')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json([
            'data' => $logs->map(fn($log) => [
                'id'          => $log->id,
                'hours'       => $log->hours,
                'description' => $log->description,
                'started_at'  => $log->started_at?->toIso8601String(),
                'date'        => $log->date->format('Y-m-d'),
                'is_running'  => $log->started_at !== null && $log->hours === null,
                'user'        => $log->user ? [
                    'id'         => $log->user->id,
                    'name'       => $log->user->name,
                    'avatar_url' => $log->user->avatar_url,
                ] : null,
                'created_at'  => $log->created_at,
            ]),
        ]);
    }

    public function store(Request $request, Task $task): JsonResponse
    {
        $validated = $request->validate([
            'hours'       => 'required|numeric|min:0.01|max:24',
            'description' => 'nullable|string|max:1000',
            'date'        => 'sometimes|date|before_or_equal:today',
        ]);

        $log = $task->timeLogs()->create([
            'user_id'     => $request->user()->id,
            'hours'       => $validated['hours'],
            'description' => $validated['description'] ?? null,
            'date'        => $validated['date'] ?? today(),
        ]);

        $task->updateActualHours();

        return response()->json([
            'message' => 'Log waktu berhasil disimpan',
            'data'    => $log->load('user:id,name,avatar'),
        ], 201);
    }

    public function startTimer(Request $request, Task $task): JsonResponse
    {
        $userId = $request->user()->id;

        // Cek jika sudah ada timer aktif untuk user ini pada task ini
        $activeTimer = $task->timeLogs()
            ->where('user_id', $userId)
            ->whereNotNull('started_at')
            ->whereNull('hours')
            ->first();

        if ($activeTimer) {
            return response()->json([
                'message' => 'Anda sudah memiliki timer yang berjalan pada task ini.'
            ], 422);
        }

        $log = $task->timeLogs()->create([
            'user_id'    => $userId,
            'started_at' => now(),
            'date'       => today(),
        ]);

        return response()->json([
            'message' => 'Timer berhasil dijalankan',
            'data'    => $log->load('user:id,name,avatar'),
        ], 201);
    }

    public function stopTimer(Request $request, Task $task): JsonResponse
    {
        $userId = $request->user()->id;

        // Cari timer aktif
        $activeTimer = $task->timeLogs()
            ->where('user_id', $userId)
            ->whereNotNull('started_at')
            ->whereNull('hours')
            ->first();

        if (!$activeTimer) {
            return response()->json([
                'message' => 'Tidak ada timer yang berjalan untuk task ini.'
            ], 404);
        }

        $startedAt = $activeTimer->started_at;
        $now = now();
        $diffInMinutes = $startedAt->diffInMinutes($now);
        $hours = max(0.01, round($diffInMinutes / 60, 2));

        $validated = $request->validate([
            'description' => 'nullable|string|max:1000',
        ]);

        $activeTimer->update([
            'hours'       => $hours,
            'description' => $validated['description'] ?? $activeTimer->description ?? 'Auto logged via timer',
        ]);

        $task->updateActualHours();

        return response()->json([
            'message' => 'Timer berhasil dihentikan',
            'data'    => $activeTimer->load('user:id,name,avatar'),
        ]);
    }

    public function destroy(Task $task, TaskTimeLog $timeLog): JsonResponse
    {
        if ($timeLog->task_id !== $task->id) {
            return response()->json(['message' => 'Log waktu tidak valid untuk task ini.'], 400);
        }

        $timeLog->delete();
        $task->updateActualHours();

        return response()->json(['message' => 'Log waktu berhasil dihapus']);
    }
}
