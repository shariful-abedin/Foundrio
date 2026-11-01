<?php

namespace App\Notifications;

use App\Enums\TaskStatus;
use App\Models\Task;
use App\Models\User;
use App\Notifications\Concerns\LinksToTask;
use Illuminate\Notifications\Notification;

/**
 * Tells the people involved in a task that someone else changed its status.
 */
class TaskStatusChanged extends Notification
{
    use LinksToTask;

    public function __construct(public Task $task, public User $changedBy, public TaskStatus $from) {}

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
            'title' => "Task marked {$this->task->status->label()}",
            'message' => "{$this->changedBy->name} moved “{$this->task->title}” from {$this->from->label()} to {$this->task->status->label()}.",
            'url' => $this->taskUrl($notifiable, $this->task),
        ];
    }
}
