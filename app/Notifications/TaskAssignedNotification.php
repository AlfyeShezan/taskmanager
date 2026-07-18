<?php

namespace App\Notifications;

use App\Models\Task;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\BroadcastMessage;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskAssignedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly Task $task,
        public readonly User $assignedBy
    ) {}

    public function via(object $notifiable): array
    {
        return ['database', 'broadcast', 'mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Tugas Baru: ' . $this->task->title)
            ->greeting('Halo ' . $notifiable->name . ',')
            ->line("{$this->assignedBy->name} menugaskan task \"{$this->task->title}\" kepada Anda di proyek \"{$this->task->project->name}\".")
            ->action('Lihat Detail Task', url('/projects/' . $this->task->project_id . '/tasks/' . $this->task->id))
            ->line('Terima kasih telah menggunakan aplikasi kami!');
    }

    public function toDatabase(object $notifiable): array
    {
        return [
            'task_id'       => $this->task->id,
            'task_title'    => $this->task->title,
            'project_id'    => $this->task->project_id,
            'project_name'  => $this->task->project->name,
            'assigned_by'   => $this->assignedBy->name,
            'message'       => "{$this->assignedBy->name} menugaskan task \"{$this->task->title}\" kepada Anda",
        ];
    }

    public function toBroadcast(object $notifiable): BroadcastMessage
    {
        return new BroadcastMessage($this->toDatabase($notifiable));
    }
}
