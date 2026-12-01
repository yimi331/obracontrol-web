<?php

namespace App\Models\Concerns;

use App\Models\TipoEvidencia;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Lógica compartida para los modelos que guardan archivos:
 * Evidencia, AdjuntoSolicitud y AdjuntoNovedad.
 *
 * Cada modelo que use este trait debe declarar:
 *   protected string $columnaTipo;      columna donde va FOTO / VIDEO / DOCUMENTO
 *   protected string $carpetaArchivos;  carpeta dentro del disco
 *
 * En la columna url_archivo se guarda la RUTA dentro del disco
 * (ej. "evidencias/abc123.jpg"). Para mostrarla en una vista use $modelo->url().
 */
trait ManejaArchivos
{
    /**
     * Al borrar el registro, borra también el archivo del disco.
     */
    public static function bootManejaArchivos(): void
    {
        static::deleted(function ($modelo) {
            Storage::disk(static::discoArchivos())->delete($modelo->url_archivo);
        });
    }

    /**
     * Disco donde se guardan los archivos. Por defecto "public".
     * Para usar un servicio en la nube después, se cambia en config/filesystems.php
     * agregando 'archivos' => env('FILESYSTEM_ARCHIVOS', 'public'), sin tocar los modelos.
     */
    public static function discoArchivos(): string
    {
        return config('filesystems.archivos', 'public');
    }

    /**
     * Sube el archivo y crea el registro.
     *
     * @param UploadedFile $archivo  el archivo que llega del formulario ($request->file(...))
     * @param array        $datos    las demás columnas, por ejemplo ['id_avance' => 5]
     * @return static el registro creado
     *
     * La base de datos valida el tamaño máximo según el tipo (t_tipo_evidencia).
     * Si el INSERT falla, el archivo ya subido se borra para no dejar basura
     * y el error sigue hacia el manejador global.
     */
    public static function crearDesdeArchivo(UploadedFile $archivo, array $datos): static
    {
        $modelo = new static();
        $disco  = static::discoArchivos();
        $ruta   = $archivo->store($modelo->carpetaArchivos, $disco);

        $datos['url_archivo'] = $ruta;
        // CHECK tamano_mb > 0: un archivo muy pequeño redondeado daría 0.00
        $datos['tamano_mb'] = max(0.01, round($archivo->getSize() / 1048576, 2));
        $datos[$modelo->columnaTipo] ??= static::tipoSegunMime($archivo->getMimeType());

        try {
            return static::create($datos);
        } catch (Throwable $e) {
            Storage::disk($disco)->delete($ruta);
            throw $e;
        }
    }

    /**
     * Deduce el tipo de archivo a partir del MIME.
     * image/jpeg → FOTO, video/mp4 → VIDEO, cualquier otro → DOCUMENTO.
     */
    public static function tipoSegunMime(?string $mime): string
    {
        return match (true) {
            str_starts_with((string) $mime, 'image/') => TipoEvidencia::FOTO,
            str_starts_with((string) $mime, 'video/') => TipoEvidencia::VIDEO,
            default                                   => TipoEvidencia::DOCUMENTO,
        };
    }

    /**
     * URL pública del archivo, para usar en <img src="..."> o en un enlace.
     */
    public function url(): string
    {
        return Storage::disk(static::discoArchivos())->url($this->url_archivo);
    }
}
