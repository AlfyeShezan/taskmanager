<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Notifications\TaskDeadlineNotification;
use Illuminate\Console\Command;

class CheckTaskDeadlines extends Command
{
    protected $signature = 'tasks:check-deadlines';
    protected $description = 'Periksa tenggat waktu tugas dan buat notifikasi otomatis';

    public function handle(): int
    {
        $this->info('Memeriksa tenggat waktu tugas...');

        // 1. Tasks due in 24 hours
        $upcomingTasks = Task::where('status', '!=', 'done')
            ->whereNotNull('deadline')
            ->whereBetween('deadline', [now(), now()->addDay()])
            ->whereNotNull('assigned_to')
            ->with(['assignee', 'project'])
            ->get();

        $countUpcoming = 0;
        foreach ($upcomingTasks as $task) {
            if ($task->assignee) {
                $task->assignee->notify(new TaskDeadlineNotification($task, 1));
                $countUpcoming++;
            }
        }

        // 2. Overdue Tasks
        $overdueTasks = Task::where('status', '!=', 'done')
            ->whereNotNull('deadline')
            ->where('deadline', '<', now())
            ->whereNotNull('assigned_to')
            ->with(['assignee', 'project'])
            ->get();

        $countOverdue = 0;
        foreach ($overdueTasks as $task) {
            if ($task->assignee) {
                $task->assignee->notify(new TaskDeadlineNotification($task, 0));
                $countOverdue++;
            }
        }

        $this->info("Pemeriksaan selesai. Notifikasi dibuat: {$countUpcoming} deadline dekat, {$countOverdue} overdue.");
        return Command::SUCCESS;
    }
}
