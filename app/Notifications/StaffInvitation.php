<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Sent when an admin creates a staff/admin account. The link lets the person
 * choose their own password, so the admin never knows it.
 */
class StaffInvitation extends Notification
{
    public function __construct(public string $token) {}

    public static function urlFor(User $user, string $token): string
    {
        return route('password.reset', ['token' => $token, 'email' => $user->email]);
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutes = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

        return (new MailMessage)
            ->subject('Your '.config('app.name').' account')
            ->greeting("Hello {$notifiable->name},")
            ->line('An administrator has created a '.$notifiable->role->label().' account for you at '.config('nagar.municipality').'.')
            ->action('Set your password', self::urlFor($notifiable, $this->token))
            ->line("This link expires in {$minutes} minutes. If it has expired, ask an administrator to send a new one.");
    }
}
