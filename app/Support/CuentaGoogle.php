<?php

namespace App\Support;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * "Continuar con Google": lo que comparten la web y la app.
 *
 * Se activa solo cuando el .env tiene GOOGLE_CLIENT_ID y GOOGLE_CLIENT_SECRET
 * (credencial "Aplicación web" de Google Cloud). Mientras no estén, el botón
 * no aparece y todo sigue funcionando con correo y contraseña.
 */
class CuentaGoogle
{
    /** ¿Está configurado el acceso con Google? */
    public static function activo(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    /**
     * App móvil: el teléfono inicia sesión en Google y manda el "id_token".
     * Google lo verifica (firma y vencimiento) y aquí se confirma que fue
     * emitido para ObraControl y que el correo está verificado.
     *
     * @return array{correo: string, nombre: string}|null  null si el token no sirve
     */
    public static function verificarIdToken(string $idToken): ?array
    {
        try {
            $r = Http::timeout(10)->get('https://oauth2.googleapis.com/tokeninfo', ['id_token' => $idToken]);
        } catch (\Illuminate\Http\Client\ConnectionException $e) {
            report($e);

            return null;
        }

        if (! $r->ok()) {
            Log::warning('Google (app): token rechazado por Google', ['estado' => $r->status()]);

            return null;
        }

        $d = $r->json();
        $emisorValido    = in_array($d['iss'] ?? '', ['accounts.google.com', 'https://accounts.google.com'], true);
        $paraObraControl = ($d['aud'] ?? '') === config('services.google.client_id');
        $verificado      = in_array($d['email_verified'] ?? false, [true, 'true'], true);

        if (! $emisorValido || ! $paraObraControl || ! $verificado || empty($d['email'])) {
            // Sin datos personales: solo qué comprobación falló
            Log::warning('Google (app): token no válido para ObraControl', [
                'emisor' => $emisorValido, 'para_obracontrol' => $paraObraControl,
                'aud' => $d['aud'] ?? null, 'correo_verificado' => $verificado,
            ]);

            return null;
        }

        return ['correo' => strtolower(trim($d['email'])), 'nombre' => trim((string) ($d['name'] ?? ''))];
    }
}
