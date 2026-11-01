<?php

namespace App\Notifications;

use App\Models\Task;
use App\Models\User;
use App\Notifications\Concerns\LinksToTask;
use Illuminate\Notifications\Notification;

/**
 * Tells an employee that a task has been assigned to them.
 */
class TaskAssigned extends Notification
{
    use LinksToTask;

    public function __construct(public Task $task, public User $assignedBy) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array{title: string, message: string, url: string}
     */
    public function toArray(User $notifiable): array
    {
        return [
            'title' => 'New task assigned',
            'message' => "{$this->assignedBy->name} assigned you “{$this->task->title}”, due {$this->task->deadline->format('j M Y')}.",
            'url' => $this->taskUrl($notifiable, $this->task),
        ];
    }
}
