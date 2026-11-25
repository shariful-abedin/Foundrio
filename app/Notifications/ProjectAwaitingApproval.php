<?php

namespace App\Notifications;

use App\Models\Project;
use App\Models\User;
use App\Services\SystemSettings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells Super Admins that an administrator created a project that needs
 * their approval. Sent only while approval notifications are switched on in
 * System Settings.
 */
class ProjectAwaitingApproval extends Notification
{
    public function __construct(public Project $project, public User $creator) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return app(SystemSettings::class)->notifies('email_copies') ? ['database', 'mail'] : ['database'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Project awaiting approval: {$this->project->name}")
            ->line("{$this->creator->name} created project {$this->project->reference()} “{$this->project->name}”.")
            ->action('Review the project', route('super-admin.projects.show', $this->project));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array{title: string, message: string, url: string}
     */
    public function toArray(User $notifiable): array
    {
        return [
            'title' => 'Project awaiting approval',
            'message' => "{$this->creator->name} created project {$this->project->reference()} “{$this->project->name}”.",
            'url' => route('super-admin.projects.show', $this->project),
        ];
    }
}
