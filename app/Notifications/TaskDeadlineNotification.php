<?php

namespace App\Notifications;

use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskDeadlineNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Task $task,
        public readonly int $daysLeft
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = $this->daysLeft === 0
            ? "Task \"{$this->task->title}\" jatuh tempo HARI INI!"
            : "Task \"{$this->task->title}\" jatuh tempo dalam {$this->daysLeft} hari.";

        return (new MailMessage)
            ->subject('Pengingat Deadline: ' . $this->task->title)
            ->greeting('Halo ' . $notifiable->name . ',')
            ->line($message)
            ->line("Proyek: {$this->task->project->name}")
            ->line("Batas Waktu: " . $this->task->deadline->format('d-m-Y'))
            ->action('Lihat Detail Task', url('/projects/' . $this->task->project_id . '/tasks/' . $this->task->id))
            ->line('Harap selesaikan task ini tepat waktu.');
    }

    public function toDatabase(object $notifiable): array
    {
        $message = $this->daysLeft === 0
            ? "Task \"{$this->task->title}\" jatuh tempo HARI INI!"
            : "Task \"{$this->task->title}\" jatuh tempo dalam {$this->daysLeft} hari";

        return [
            'task_id'      => $this->task->id,
            'task_title'   => $this->task->title,
            'project_id'   => $this->task->project_id,
            'project_name' => $this->task->project->name,
            'deadline'     => $this->task->deadline->format('Y-m-d'),
            'days_left'    => $this->daysLeft,
            'message'      => $message,
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toDatabase($notifiable));
    }
}
