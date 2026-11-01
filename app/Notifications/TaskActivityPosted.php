<?php

namespace App\Notifications;

use App\Models\Task;
use App\Models\User;
use App\Notifications\Concerns\LinksToTask;
use Illuminate\Notifications\Notification;

/**
 * Tells the people involved in a task about a new comment or work update.
 */
class TaskActivityPosted extends Notification
{
    use LinksToTask;

    public const COMMENT = 'comment';

    public const WORK_UPDATE = 'work_update';

    public function __construct(public Task $task, public User $author, public string $kind) {}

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
        $isComment = $this->kind === self::COMMENT;

        return [
            'title' => $isComment ? 'New comment' : 'New work update',
            'message' => $isComment
                ? "{$this->author->name} commented on “{$this->task->title}”."
                : "{$this->author->name} posted a work update on “{$this->task->title}”.",
            'url' => $this->taskUrl($notifiable, $this->task),
        ];
    }
}
