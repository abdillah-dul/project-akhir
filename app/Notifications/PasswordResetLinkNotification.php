<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PasswordResetLinkNotification extends Notification
{
    public function __construct(public string $token) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(User $notifiable): MailMessage
    {
        $resetUrl = route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ]);
        $expirationMinutes = config('auth.passwords.users.expire');

        return (new MailMessage)
            ->subject('Tautan reset password DulAuto')
            ->view('emails.password-reset-link', [
                'name' => $notifiable->name,
                'resetUrl' => $resetUrl,
                'expirationMinutes' => $expirationMinutes,
            ]);
    }
}
