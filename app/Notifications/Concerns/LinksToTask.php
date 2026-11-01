<?php

namespace App\Notifications\Concerns;

use App\Models\Task;
use App\Models\User;

/**
 * Task notifications link to the task page of the recipient's own area, so
 * an employee is never sent to an admin URL.
 */
trait LinksToTask
{
    protected function taskUrl(User $notifiable, Task $task): string
    {
        return route($notifiable->role->taskRoute(), $task);
    }
}
