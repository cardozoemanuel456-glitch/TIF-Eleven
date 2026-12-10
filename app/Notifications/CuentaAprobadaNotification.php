<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * M3-04 · Aviso al alumno cuando Preceptoría aprueba su cuenta. Sin datos personales.
 * Se envía por la cola para que la aprobación no espere al servidor de correo.
 */
class CuentaAprobadaNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('[Eleven] Tu cuenta fue aprobada')
            ->greeting('Hola')
            ->line('Preceptoría aprobó tu registro. Ya podés ingresar a Eleven con tu correo y tu contraseña.')
            ->action('Ingresar a Eleven', route('login'))
            ->salutation('Equipo de Eleven');
    }
}
