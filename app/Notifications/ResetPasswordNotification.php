<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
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
            ->subject(__('mail.reset.subject'))
            ->greeting(__('mail.greeting', ['name' => $notifiable->name]))
            ->line(__('mail.reset.line'))
            ->action(__('mail.reset.action'), route('password.reset', ['token' => $this->token, 'email' => $notifiable->email]))
            ->line(__('mail.reset.expiry', ['minutes' => config('auth.passwords.users.expire')]))
            ->line(__('mail.reset.ignore'))
            ->salutation(config('app.name'));
    }
}
