<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Prueba la configuración de correo del .env enviando un mensaje corto.
 *   php artisan correo:probar tucorreo@gmail.com
 */
class ProbarCorreo extends Command
{
    protected $signature = 'correo:probar {destino : Correo al que se envía la prueba}';

    protected $description = 'Envía un correo de prueba con la configuración MAIL_* del .env';

    public function handle(): int
    {
        $destino = $this->argument('destino');
        $this->line('Servidor: ' . config('mail.default') . ' · ' . config('mail.mailers.smtp.host') . ':' . config('mail.mailers.smtp.port'));
        $this->line('Remitente: ' . config('mail.from.address'));

        try {
            Mail::raw(
                "Hola:\n\nEste es un correo de prueba de ObraControl. Si lo recibiste, el envío de correos "
                . "(por ejemplo, \"¿Olvidaste tu contraseña?\") ya funciona.\n\nEquipo ObraControl",
                fn ($m) => $m->to($destino)->subject('Prueba de correo | ObraControl'),
            );
        } catch (\Throwable $e) {
            $this->error('No se pudo enviar: ' . $e->getMessage());

            return self::FAILURE;
        }

        if (config('mail.default') === 'log') {
            $this->warn('MAIL_MAILER=log: el correo NO salió a internet, quedó en storage/logs/laravel.log.');
        } else {
            $this->info("Enviado a {$destino}. Revisa la bandeja de entrada y la carpeta de spam.");
        }

        return self::SUCCESS;
    }
}
