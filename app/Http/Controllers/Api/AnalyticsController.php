<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Sprint;
use App\Models\Task;
use App\Models\TaskTimeLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    public function projectAnalytics(Request $request, Project $project): JsonResponse
    {
        $user = $request->user();

        // Authorize access
        if ($project->owner_id !== $user->id && !$project->members()->where('users.id', $user->id)->exists()) {
            return response()->json(['message' => 'Unauthorized access to project'], 403);
        }

        // Determine Sprint ID
        $sprintId = $request->input('sprint_id');
        $sprint = null;

        if ($sprintId) {
            $sprint = $project->sprints()->find($sprintId);
        } else {
            // Default to active sprint, or first planned/completed sprint
            $sprint = $project->sprints()->where('status', 'active')->first() 
                ?? $project->sprints()->orderBy('start_date')->first();
        }

        $sprintsList = $project->sprints()->orderBy('created_at', 'desc')->get()->map(fn($s) => [
            'id'     => $s->id,
            'name'   => $s->name,
            'status' => $s->status,
        ]);

        $burndownData = [
            'labels'           => [],
            'ideal_tasks'      => [],
            'actual_tasks'     => [],
            'ideal_hours'      => [],
            'actual_hours'     => [],
        ];

        if ($sprint) {
            $startDate = Carbon::parse($sprint->start_date ?? $sprint->created_at)->startOfDay();
            $endDate = Carbon::parse($sprint->end_date ?? $sprint->created_at->copy()->addDays(14))->endOfDay();

            // Handle edge case where end date is before start date
            if ($endDate->lt($startDate)) {
                $endDate = $startDate->copy()->addDays(14)->endOfDay();
            }

            // Generate daily date array
            $dates = [];
            $current = $startDate->copy();
            while ($current->lte($endDate)) {
                $dates[] = $current->copy();
                $current->addDay();
            }

            $totalDays = count($dates) - 1;
            $sprintTasksQuery = Task::where('sprint_id', $sprint->id);
            $totalTasks = $sprintTasksQuery->count();
            $totalHours = (float) $sprintTasksQuery->sum('estimated_hours');

            foreach ($dates as $index => $day) {
                $burndownData['labels'][] = $day->format('d M');

                // Completed tasks up to this day
                $completedTasksCount = Task::where('sprint_id', $sprint->id)
                    ->where('status', 'done')
                    ->where('completed_at', '<=', $day->copy()->endOfDay())
                    ->count();

                // Completed hours up to this day
                $completedHours = (float) Task::where('sprint_id', $sprint->id)
                    ->where('status', 'done')
                    ->where('completed_at', '<=', $day->copy()->endOfDay())
                    ->sum('estimated_hours');

                // Actual remaining work
                // We show actual line up to today (we don't plot future dates with fake zero lines)
                if ($day->isPast() || $day->isToday()) {
                    $burndownData['actual_tasks'][] = max(0, $totalTasks - $completedTasksCount);
                    $burndownData['actual_hours'][] = max(0.0, round($totalHours - $completedHours, 2));
                }

                // Ideal remaining work calculation
                if ($totalDays > 0) {
                    $idealTasksVal = max(0.0, $totalTasks - ($index * ($totalTasks / $totalDays)));
                    $idealHoursVal = max(0.0, $totalHours - ($index * ($totalHours / $totalDays)));
                } else {
                    $idealTasksVal = 0.0;
                    $idealHoursVal = 0.0;
                }

                $burndownData['ideal_tasks'][] = round($idealTasksVal, 2);
                $burndownData['ideal_hours'][] = round($idealHoursVal, 2);
            }
        }

        // Status Distribution
        $tasksQuery = $sprint 
            ? Task::where('sprint_id', $sprint->id) 
            : Task::where('project_id', $project->id);

        $statusCounts = $tasksQuery->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $statusDistribution = [
            'todo'        => $statusCounts['todo'] ?? 0,
            'in_progress' => $statusCounts['in_progress'] ?? 0,
            'review'      => $statusCounts['review'] ?? 0,
            'done'        => $statusCounts['done'] ?? 0,
        ];

        // Team Productivity (All project members + Owner)
        $members = collect([$project->owner])
            ->concat($project->members)
            ->unique('id');

        $teamProductivity = [];
        foreach ($members as $member) {
            $memberTasksQuery = Task::where('assigned_to', $member->id);
            if ($sprint) {
                $memberTasksQuery->where('sprint_id', $sprint->id);
            } else {
                $memberTasksQuery->where('project_id', $project->id);
            }

            $totalAssigned = $memberTasksQuery->count();
            $completedTasks = (clone $memberTasksQuery)->where('status', 'done')->count();

            // Sum time logs
            $logsQuery = TaskTimeLog::where('user_id', $member->id);
            if ($sprint) {
                $logsQuery->whereIn('task_id', Task::where('sprint_id', $sprint->id)->pluck('id'));
            } else {
                $logsQuery->whereIn('task_id', $project->tasks()->pluck('id'));
            }
            $hoursLogged = round($logsQuery->sum('hours'), 2);

            $teamProductivity[] = [
                'id'              => $member->id,
                'name'            => $member->name,
                'avatar_url'      => $member->avatar_url,
                'tasks_assigned'  => $totalAssigned,
                'tasks_completed' => $completedTasks,
                'hours_logged'    => $hoursLogged,
            ];
        }

        return response()->json([
            'data' => [
                'sprint'              => $sprint ? [
                    'id'          => $sprint->id,
                    'name'        => $sprint->name,
                    'start_date'  => $sprint->start_date?->format('Y-m-d'),
                    'end_date'    => $sprint->end_date?->format('Y-m-d'),
                    'status'      => $sprint->status,
                    'description' => $sprint->description,
                ] : null,
                'sprints_list'        => $sprintsList,
                'burndown_chart'      => $burndownData,
                'status_distribution' => $statusDistribution,
                'team_productivity'   => $teamProductivity,
            ],
        ]);
    }
}
