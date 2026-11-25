<?php

namespace App\Notifications;

use App\Models\User;
use App\Services\SystemSettings;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Tells Super Admins about a security event, such as an account locked out
 * after repeated failed sign-ins. Sent only while security alerts are switched
 * on in System Settings; an email copy is added when email copies are on.
 */
class SecurityAlert extends Notification
{
    public function __construct(public string $title, public string $message) {}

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
            ->subject("Security alert: {$this->title}")
            ->line($this->message)
            ->action('Open security centre', route('super-admin.security.index'));
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array{title: string, message: string, url: string}
     */
    public function toArray(User $notifiable): array
    {
        return [
            'title' => $this->title,
            'message' => $this->message,
            'url' => route('super-admin.security.index'),
        ];
    }
}
