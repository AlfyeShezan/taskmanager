<?php

namespace App\Notifications;

use App\Models\Task;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskMentionNotification extends Notification
{
    use Queueable;

    protected Task $task;
    protected User $mentioner;
    protected string $commentText;

    public function __construct(Task $task, User $mentioner, string $commentText)
    {
        $this->task = $task;
        $this->mentioner = $mentioner;
        $this->commentText = $commentText;
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Anda Disebut dalam Komentar Tugas: ' . $this->task->title)
            ->greeting('Halo ' . $notifiable->name . ',')
            ->line($this->mentioner->name . ' menyebut Anda dalam komentar tugas "' . $this->task->title . '".')
            ->line('Komentar: "' . $this->commentText . '"')
            ->action('Lihat Tugas', url('/tasks/' . $this->task->id))
            ->line('Terima kasih telah menggunakan aplikasi manajemen tugas kami!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'task_id'      => $this->task->id,
            'task_title'   => $this->task->title,
            'mentioner_id' => $this->mentioner->id,
            'mentioner'    => $this->mentioner->name,
            'message'      => $this->mentioner->name . ' menyebut Anda di komentar tugas: ' . $this->task->title,
            'type'         => 'mention',
        ];
    }
}
