<?php

namespace App\Console\Commands;

use App\Models\Task;
use App\Notifications\TaskDeadlineNotification;
use Illuminate\Console\Command;

class SendDeadlineReminders extends Command
{
    protected $signature = 'tasks:send-deadline-reminders';
    protected $description = 'Kirim notifikasi pengingat deadline task';

    public function handle(): void
    {
        $this->info('Mengirim pengingat deadline...');

        // Tasks yang deadline-nya hari ini
        $todayTasks = Task::with(['assignee', 'project'])
            ->whereDate('deadline', today())
            ->where('status', '!=', 'done')
            ->whereNotNull('assigned_to')
            ->get();

        foreach ($todayTasks as $task) {
            $task->assignee->notify(new TaskDeadlineNotification($task, 0));
        }

        // Tasks yang deadline-nya 1 hari lagi
        $tomorrowTasks = Task::with(['assignee', 'project'])
            ->whereDate('deadline', today()->addDay())
            ->where('status', '!=', 'done')
            ->whereNotNull('assigned_to')
            ->get();

        foreach ($tomorrowTasks as $task) {
            $task->assignee->notify(new TaskDeadlineNotification($task, 1));
        }

        // Tasks yang deadline-nya 3 hari lagi
        $in3DaysTasks = Task::with(['assignee', 'project'])
            ->whereDate('deadline', today()->addDays(3))
            ->where('status', '!=', 'done')
            ->whereNotNull('assigned_to')
            ->get();

        foreach ($in3DaysTasks as $task) {
            $task->assignee->notify(new TaskDeadlineNotification($task, 3));
        }

        $total = $todayTasks->count() + $tomorrowTasks->count() + $in3DaysTasks->count();
        $this->info("Berhasil mengirim {$total} notifikasi deadline.");
    }
}
