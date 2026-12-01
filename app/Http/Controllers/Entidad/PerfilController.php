<?php

namespace App\Http\Controllers\Entidad;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Perfil de la entidad: datos, certificado de idoneidad y solicitud de verificación.
 */
class PerfilController extends Controller
{
    public function edit(Request $request): View
    {
        return view('entidad.perfil', ['entidad' => $request->user()->entidad]);
    }

    public function update(Request $request): RedirectResponse
    {
        $entidad = $request->user()->entidad;

        // Limpieza: "900.123.456-7" → "900123456-7", "+57 601 234 5678" → "+576012345678"
        $request->merge([
            'nit'               => preg_replace('/[\s.]/', '', (string) $request->nit),
            'telefono_contacto' => preg_replace('/[\s\-().]/', '', (string) $request->telefono_contacto),
        ]);

        $datos = $request->validate([
            'razon_social'      => ['required', 'string', 'max:120'],
            'nit'               => ['required', 'regex:/^[0-9]{8,10}-[0-9]$/',
                                    Rule::unique('t_entidad', 'nit')->ignore($entidad->id_entidad, 'id_entidad')],
            'telefono_contacto' => ['required', 'regex:/^(\+57)?[0-9]{7,10}$/'],
            'descripcion'       => ['nullable', 'string', 'max:500'],
            'certificado'       => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
        ], [
            'nit.regex'               => 'El NIT debe tener de 8 a 10 números, un guion y el dígito de verificación: 900123456-7.',
            'telefono_contacto.regex' => 'El teléfono debe tener entre 7 y 10 números (puede empezar por +57).',
        ]);

        if ($request->hasFile('certificado')) {
            $disco = config('filesystems.archivos', 'public');
            if ($entidad->certificado_url) {
                Storage::disk($disco)->delete($entidad->certificado_url);
            }
            $datos['certificado_url'] = $request->file('certificado')->store('certificados', $disco);
        }
        unset($datos['certificado']);

        $entidad->update($datos);

        return back()->with('ok', 'Los datos de la entidad se guardaron.');
    }

    /**
     * Envía la entidad al super admin para que la verifique.
     * La base de datos exige NIT, certificado, descripción y teléfono.
     */
    public function enviarVerificacion(Request $request): RedirectResponse
    {
        $entidad = $request->user()->entidad;

        if (! $entidad->estaCompleta()) {
            return back()->with('error', 'Para pedir la verificación completa el NIT, el certificado, la descripción y el teléfono.');
        }

        $entidad->enviarAVerificacion();

        return back()->with('ok', 'Tu entidad quedó en revisión. Te avisaremos cuando el administrador la verifique.');
    }
}
