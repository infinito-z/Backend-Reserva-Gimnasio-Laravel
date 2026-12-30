<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Support\FrontendUrl;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StaffInvitation extends Notification
{
    public function __construct(private readonly string $gymName, private readonly string $token) {}

    /** @return list<string> */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        return (new MailMessage)
            ->subject("Invitación de {$this->gymName}")
            ->line("{$this->gymName} te invita a formar parte de su equipo.")
            ->action('Ver invitación', FrontendUrl::to('invitacion', $this->token))
            ->line('El enlace vence en 7 días. Si no esperabas esta invitación, ignora este mensaje.');
    }
}
