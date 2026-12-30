<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\User;
use App\Support\FrontendUrl;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPassword extends Notification
{
    public function __construct(private readonly string $token) {}

    /** @return list<string> */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(User $user): MailMessage
    {
        return (new MailMessage)
            ->subject('Cambia tu contraseña')
            ->line('Recibimos una solicitud para cambiar tu contraseña.')
            ->action('Cambiar contraseña', FrontendUrl::to('cambiar-contrasena', $this->token).'?'.http_build_query(['correo' => $user->email]))
            ->line('El enlace vence en 60 minutos. Si no fuiste tú, ignora este mensaje: tu contraseña no cambiará.');
    }
}
