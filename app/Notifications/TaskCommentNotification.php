<?php

namespace App\Notifications;

use App\Models\Task;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskCommentNotification extends Notification
{
    use Queueable;

    protected Task $task;
    protected User $commenter;
    protected string $commentText;

    public function __construct(Task $task, User $commenter, string $commentText)
    {
        $this->task = $task;
        $this->commenter = $commenter;
        $this->commentText = $commentText;
    }

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Komentar Baru pada Tugas: ' . $this->task->title)
            ->greeting('Halo ' . $notifiable->name . ',')
            ->line($this->commenter->name . ' menambahkan komentar pada tugas "' . $this->task->title . '" yang Anda ikuti.')
            ->line('Komentar: "' . $this->commentText . '"')
            ->action('Lihat Tugas', url('/tasks/' . $this->task->id))
            ->line('Terima kasih telah menggunakan aplikasi manajemen tugas kami!');
    }

    public function toArray(object $notifiable): array
    {
        return [
            'task_id'      => $this->task->id,
            'task_title'   => $this->task->title,
            'commenter_id' => $this->commenter->id,
            'commenter'    => $this->commenter->name,
            'message'      => $this->commenter->name . ' mengomentari tugas: ' . $this->task->title,
            'type'         => 'comment',
        ];
    }
}
