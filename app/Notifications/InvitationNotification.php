<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class InvitationNotification extends Notification
{
    public function __construct(public readonly string $token) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(__('mail.invitation.subject', ['app' => config('app.name')]))
            ->greeting(__('mail.greeting', ['name' => $notifiable->name]))
            ->line(__('mail.invitation.line', ['app' => config('app.name')]))
            ->action(__('mail.invitation.action'), route('invitation.show', ['token' => $this->token, 'email' => $notifiable->email]))
            ->line(__('mail.invitation.expiry', ['days' => intdiv(config('auth.passwords.invitations.expire'), 1440)]))
            ->salutation(config('app.name'));
    }
}
