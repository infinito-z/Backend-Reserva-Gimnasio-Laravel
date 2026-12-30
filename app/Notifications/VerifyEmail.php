<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Models\User;
use App\Support\EmailVerificationToken;
use App\Support\FrontendUrl;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * No incluye el nombre: lo escribe quien se registra, que podría no ser el dueño del correo.
 */
class VerifyEmail extends Notification
{
    /** @return list<string> */
    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(User $user): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirma tu correo')
            ->line('Confirma tu correo para unirte a un gimnasio y reservar.')
            ->action('Confirmar correo', FrontendUrl::to('verificar-correo', EmailVerificationToken::for($user)))
            ->line('El enlace vence en 24 horas. Si no creaste esta cuenta, ignora este mensaje.');
    }
}
