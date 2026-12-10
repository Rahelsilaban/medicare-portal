<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EmailOtpNotification extends Notification
{
    public function __construct(public readonly string $code) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Kode verifikasi MediCare Portal')
            ->line('Kode verifikasi kamu:')
            ->line($this->code)
            ->line('Berlaku 10 menit. Jangan bagikan kode ini kepada siapa pun.');
    }
}
