<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Correo de "¿Olvidaste tu contraseña?" con el enlace para crear una nueva.
 *
 * Con MAIL_MAILER=smtp (Gmail, ver .env) llega al correo de verdad.
 * Con MAIL_MAILER=log NO sale a internet: queda al final de storage/logs/laravel.log.
 * Probar la configuración:  php artisan correo:probar tucorreo@gmail.com
 */
class RestablecerPassword extends Notification
{
    public function __construct(public string $token)
    {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $enlace  = route('password.reset', ['token' => $this->token, 'correo' => $notifiable->correo]);
        $minutos = config('auth.passwords.users.expire');

        return (new MailMessage)
            ->subject('Restablecer tu contraseña | ObraControl')
            ->greeting('Hola,')
            ->line('Recibimos una solicitud para restablecer la contraseña de tu cuenta en ObraControl.')
            ->action('Crear una contraseña nueva', $enlace)
            ->line("Este enlace vence en {$minutos} minutos y solo se puede usar una vez.")
            ->line('Si no fuiste tú, ignora este correo: tu contraseña no cambia.')
            ->salutation('Equipo ObraControl');
    }
}
