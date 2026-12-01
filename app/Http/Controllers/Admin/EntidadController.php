<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Entidad;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * El super admin revisa las entidades y las verifica o rechaza.
 * Hasta que una entidad está VERIFICADA no puede vincular trabajadores ni recibir solicitudes.
 */
class EntidadController extends Controller
{
    public function index(Request $request): View
    {
        $estado = $request->query('estado', Entidad::PENDIENTE);

        $request->validate([
            'estado' => ['nullable', Rule::in(['TODAS', Entidad::BORRADOR, Entidad::PENDIENTE, Entidad::VERIFICADA, Entidad::RECHAZADA])],
        ]);

        $entidades = Entidad::query()
            ->when($estado !== 'TODAS', fn ($q) => $q->where('estado_verificacion', $estado))
            ->with('administrador')
            ->orderBy('razon_social')
            ->get();

        return view('admin.entidades.index', compact('entidades', 'estado'));
    }

    public function show(Entidad $entidad): View
    {
        $entidad->load('administrador')->loadCount('trabajadores');

        return view('admin.entidades.show', compact('entidad'));
    }

    public function verificar(Entidad $entidad): RedirectResponse
    {
        if ($entidad->estado_verificacion !== Entidad::PENDIENTE) {
            return back()->with('error', 'Solo se verifican entidades que pidieron la verificación (PENDIENTE).');
        }

        $entidad->verificar();

        return back()->with('ok', "{$entidad->razon_social} quedó verificada.");
    }

    public function rechazar(Request $request, Entidad $entidad): RedirectResponse
    {
        $datos = $request->validate(['motivo' => ['required', 'string', 'max:300']]);

        if ($entidad->estado_verificacion !== Entidad::PENDIENTE) {
            return back()->with('error', 'Solo se rechazan entidades que pidieron la verificación (PENDIENTE).');
        }

        $entidad->rechazar($datos['motivo']);

        return back()->with('ok', "{$entidad->razon_social} fue rechazada. La entidad verá el motivo y podrá corregir.");
    }
}
