<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->hasRole('admin');

        return response()->json([
            'stats'           => $this->getStats($user, $isAdmin),
            'recent_tasks'    => $this->getRecentTasks($user, $isAdmin),
            'overdue_tasks'   => $this->getOverdueTasks($user, $isAdmin),
            'task_by_status'  => $this->getTasksByStatus($user, $isAdmin),
            'recent_projects' => $this->getRecentProjects($user, $isAdmin),
            'upcoming_deadlines' => $this->getUpcomingDeadlines($user, $isAdmin),
        ]);
    }

    public function productivity(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = $user->hasRole('admin');
        $period = $request->input('period', '30'); // days

        $startDate = now()->subDays((int)$period);

        $query = Task::where('created_at', '>=', $startDate);

        if (!$isAdmin) {
            $query->where(function ($q) use ($user) {
                $q->where('assigned_to', $user->id)->orWhere('created_by', $user->id);
            });
        }

        $completed = (clone $query)->where('status', 'done')->where('completed_at', '>=', $startDate)->count();
        $created = (clone $query)->count();

        // Produktivitas per hari dalam 7 hari terakhir
        $dailyStats = Task::where('completed_at', '>=', now()->subDays(7))
            ->where('status', 'done')
            ->when(!$isAdmin, fn($q) => $q->where('assigned_to', $user->id))
            ->selectRaw('DATE(completed_at) as date, COUNT(*) as count')
            ->groupBy('date')
            ->orderBy('date')
            ->get()
            ->keyBy('date');

        $last7Days = collect(range(6, 0))->map(function ($i) use ($dailyStats) {
            $date = now()->subDays($i)->format('Y-m-d');
            return [
                'date'  => $date,
                'count' => $dailyStats[$date]->count ?? 0,
            ];
        });

        // Top performers (admin only)
        $topPerformers = $isAdmin
            ? User::withCount(['assignedTasks as completed_tasks' => fn($q) => $q->where('status', 'done')->where('completed_at', '>=', $startDate)])
                ->orderBy('completed_tasks', 'desc')
                ->limit(5)
                ->get()
                ->map(fn($u) => [
                    'id'              => $u->id,
                    'name'            => $u->name,
                    'avatar_url'      => $u->avatar_url,
                    'completed_tasks' => $u->completed_tasks,
                ])
            : [];

        return response()->json([
            'period'          => $period,
            'completed'       => $completed,
            'created'         => $created,
            'completion_rate' => $created > 0 ? round($completed / $created * 100, 1) : 0,
            'daily_stats'     => $last7Days,
            'top_performers'  => $topPerformers,
            'user_stats'      => $user->productivityStats(),
        ]);
    }

    private function getStats(User $user, bool $isAdmin): array
    {
        $projectQuery = $isAdmin
            ? Project::query()
            : Project::where(function ($q) use ($user) {
                $q->where('owner_id', $user->id)
                  ->orWhereHas('members', fn($m) => $m->where('user_id', $user->id));
            });

        $taskQuery = $isAdmin
            ? Task::query()
            : Task::where('assigned_to', $user->id);

        return [
            'total_projects'   => (clone $projectQuery)->count(),
            'active_projects'  => (clone $projectQuery)->where('status', 'active')->count(),
            'total_tasks'      => (clone $taskQuery)->count(),
            'completed_tasks'  => (clone $taskQuery)->where('status', 'done')->count(),
            'in_progress'      => (clone $taskQuery)->where('status', 'in_progress')->count(),
            'overdue_tasks'    => (clone $taskQuery)->overdue()->count(),
            'total_users'      => $isAdmin ? User::count() : null,
        ];
    }

    private function getRecentTasks(User $user, bool $isAdmin): array
    {
        $query = $isAdmin
            ? Task::with(['assignee', 'project'])
            : Task::with(['assignee', 'project'])->where('assigned_to', $user->id);

        return $query->latest()->limit(5)->get()->map(fn($t) => [
            'id'           => $t->id,
            'title'        => $t->title,
            'status'       => $t->status,
            'priority'     => $t->priority,
            'deadline'     => $t->deadline?->format('Y-m-d'),
            'project_name' => $t->project?->name ?? '—',
            'assignee'     => $t->assignee?->name,
        ])->toArray();
    }

    private function getOverdueTasks(User $user, bool $isAdmin): array
    {
        $query = $isAdmin
            ? Task::with(['assignee', 'project'])->overdue()
            : Task::with(['assignee', 'project'])->overdue()->where('assigned_to', $user->id);

        return $query->orderBy('deadline')->limit(5)->get()->map(fn($t) => [
            'id'           => $t->id,
            'title'        => $t->title,
            'deadline'     => $t->deadline?->format('Y-m-d'),
            'project_name' => $t->project?->name ?? '—',
            'assignee'     => $t->assignee?->name,
        ])->toArray();
    }

    private function getTasksByStatus(User $user, bool $isAdmin): array
    {
        $query = $isAdmin
            ? Task::selectRaw('status, COUNT(*) as count')
            : Task::selectRaw('status, COUNT(*) as count')->where('assigned_to', $user->id);

        return $query->groupBy('status')->get()
            ->pluck('count', 'status')
            ->toArray();
    }

    private function getRecentProjects(User $user, bool $isAdmin): array
    {
        $query = $isAdmin
            ? Project::with('owner')->withCount('tasks')
            : Project::with('owner')->withCount('tasks')->where(function ($q) use ($user) {
                $q->where('owner_id', $user->id)
                  ->orWhereHas('members', fn($m) => $m->where('user_id', $user->id));
            });

        return $query->latest()->limit(5)->get()->map(fn($p) => [
            'id'         => $p->id,
            'name'       => $p->name,
            'color'      => $p->color,
            'status'     => $p->status,
            'progress'   => $p->progress,
            'tasks_count'=> $p->tasks_count,
            'deadline'   => $p->deadline?->format('Y-m-d'),
        ])->toArray();
    }

    private function getUpcomingDeadlines(User $user, bool $isAdmin): array
    {
        $query = Task::with(['project'])
            ->whereNotNull('deadline')
            ->where('deadline', '>=', now())
            ->where('deadline', '<=', now()->addDays(7))
            ->where('status', '!=', 'done');

        if (!$isAdmin) {
            $query->where('assigned_to', $user->id);
        }

        return $query->orderBy('deadline')->limit(10)->get()->map(fn($t) => [
            'id'           => $t->id,
            'title'        => $t->title,
            'deadline'     => $t->deadline->format('Y-m-d'),
            'priority'     => $t->priority,
            'project_name' => $t->project?->name ?? '—',
        ])->toArray();
    }
}
