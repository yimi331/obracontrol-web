<?php

namespace App\Http\Controllers\Cliente;

use App\Http\Controllers\Controller;
use App\Models\AdjuntoSolicitud;
use App\Models\Solicitud;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Agregar o quitar archivos de una solicitud (planos, fotos del sitio...).
 */
class AdjuntoSolicitudController extends Controller
{
    public function store(Request $request, Solicitud $solicitud): RedirectResponse
    {
        $this->authorize('adjuntar', $solicitud);

        $request->validate([
            'archivos'   => ['required', 'array', 'max:10'],
            'archivos.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf,doc,docx,mp4,mov', 'max:102400'],
        ]);

        foreach ($request->file('archivos') as $archivo) {
            AdjuntoSolicitud::crearDesdeArchivo($archivo, ['id_solicitud' => $solicitud->id_solicitud]);
        }

        return back()->with('ok', 'Archivos agregados.');
    }

    public function destroy(AdjuntoSolicitud $adjunto): RedirectResponse
    {
        $this->authorize('adjuntar', $adjunto->solicitud);

        $adjunto->delete();   // ManejaArchivos borra también el archivo del disco

        return back()->with('ok', 'Archivo eliminado.');
    }
}
