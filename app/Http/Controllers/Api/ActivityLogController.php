<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller
{
    public function projectActivities(Request $request, Project $project): JsonResponse
    {
        // Ambil semua ID task di dalam project ini untuk menyertakan aktivitas task tersebut
        $taskIds = $project->tasks()->pluck('id')->toArray();

        // Cari aktivitas project itu sendiri ATAU task yang ada di dalamnya
        $activities = Activity::where(function ($q) use ($project) {
            $q->where('subject_type', Project::class)
              ->where('subject_id', $project->id);
        })->orWhere(function ($q) use ($taskIds) {
            $q->where('subject_type', Task::class)
              ->whereIn('subject_id', $taskIds);
        })
        ->with(['causer', 'subject'])
        ->orderBy('created_at', 'desc')
        ->paginate(20);

        return response()->json([
            'data' => $activities->map(fn($act) => $this->formatActivity($act)),
            'meta' => [
                'total'        => $activities->total(),
                'current_page' => $activities->currentPage(),
                'last_page'    => $activities->lastPage(),
            ],
        ]);
    }

    public function taskActivities(Request $request, Task $task): JsonResponse
    {
        $activities = Activity::where('subject_type', Task::class)
            ->where('subject_id', $task->id)
            ->with(['causer', 'subject'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json([
            'data' => $activities->map(fn($act) => $this->formatActivity($act)),
            'meta' => [
                'total'        => $activities->total(),
                'current_page' => $activities->currentPage(),
                'last_page'    => $activities->lastPage(),
            ],
        ]);
    }

    private function formatActivity(Activity $activity): array
    {
        $causer = $activity->causer;
        $subject = $activity->subject;

        $subjectName = '';
        if ($subject) {
            if ($subject instanceof Project) {
                $subjectName = $subject->name;
            } elseif ($subject instanceof Task) {
                $subjectName = $subject->title;
            }
        }

        // Format perubahan field agar lebih mudah dibaca oleh frontend
        $changes = [];
        if (isset($activity->properties['attributes'])) {
            $attrs = $activity->properties['attributes'];
            $old = $activity->properties['old'] ?? [];
            foreach ($attrs as $key => $value) {
                if (in_array($key, ['created_at', 'updated_at', 'password'])) {
                    continue;
                }
                $changes[$key] = [
                    'old' => $old[$key] ?? null,
                    'new' => $value,
                ];
            }
        }

        return [
            'id'           => $activity->id,
            'description'  => $activity->description,
            'event'        => $activity->event ?? $activity->description,
            'subject_type' => class_basename($activity->subject_type),
            'subject_id'   => $activity->subject_id,
            'subject_name' => $subjectName,
            'causer'       => $causer ? [
                'id'   => $causer->id,
                'name' => $causer->name,
            ] : null,
            'changes'      => $changes,
            'created_at'   => $activity->created_at,
        ];
    }
}
