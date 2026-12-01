<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Entidad;
use App\Models\Rol;
use App\Models\Vistas\VBitacoraProceso;
use App\Models\Vistas\VResumenObra;
use Illuminate\View\View;

class InicioController extends Controller
{
    /** Panel del super admin: entidades por verificar, usuarios por rol, obras y procesos nocturnos. */
    public function __invoke(): View
    {
        return view('admin.inicio', [
            'entidadesPendientes' => Entidad::pendientes()->count(),
            'usuariosPorRol'      => Rol::withCount('usuarios')->orderBy('id_rol')->get(),
            'obrasPorEstado'      => VResumenObra::selectRaw('estado, COUNT(*) AS total')->groupBy('estado')->pluck('total', 'estado'),
            'procesos'            => VBitacoraProceso::orderBy('proceso')->get(),
        ]);
    }
}
