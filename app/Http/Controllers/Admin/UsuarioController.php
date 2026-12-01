<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Cuentas de acceso: buscar, suspender y reactivar.
 */
class UsuarioController extends Controller
{
    public function index(Request $request): View
    {
        $buscar = trim((string) $request->query('buscar'));
        $rol    = $request->query('rol');

        $usuarios = Usuario::query()
            ->with('rol')
            ->when($buscar !== '', fn ($q) => $q->where('correo', 'like', "%{$buscar}%"))
            ->when($rol, fn ($q) => $q->whereHas('rol', fn ($r) => $r->where('nombre_rol', $rol)))
            ->orderByDesc('fecha_registro')
            ->paginate(25)
            ->withQueryString();

        return view('admin.usuarios.index', [
            'usuarios' => $usuarios,
            'roles'    => Rol::orderBy('id_rol')->pluck('nombre_rol'),
            'buscar'   => $buscar,
            'rol'      => $rol,
        ]);
    }

    public function suspender(Request $request, Usuario $usuario): RedirectResponse
    {
        if ($usuario->is($request->user())) {
            return back()->with('error', 'No puedes suspender tu propia cuenta.');
        }

        $usuario->suspender();

        return back()->with('ok', "La cuenta {$usuario->correo} quedó suspendida.");
    }

    public function activar(Usuario $usuario): RedirectResponse
    {
        $usuario->activar();

        return back()->with('ok', "La cuenta {$usuario->correo} quedó activa.");
    }
}
