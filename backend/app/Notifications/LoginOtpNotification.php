<?php

namespace App\Notifications;

use App\Mail\AccountMail;
use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class LoginOtpNotification extends Notification
{
    public function __construct(#[\SensitiveParameter] public string $code, public int $minutes)
    {
    }

    public function via(User $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(User $notifiable): MailMessage
    {
        return AccountMail::loginOtp($notifiable, $this->code, $this->minutes);
    }
}
