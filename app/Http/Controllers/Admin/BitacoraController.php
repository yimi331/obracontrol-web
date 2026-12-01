<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BitacoraProceso;
use App\Models\Vistas\VBitacoraProceso;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Procesos automáticos (eventos nocturnos de MySQL): ver cómo corrieron y
 * ejecutarlos a mano, por ejemplo para mostrarlos en la sustentación sin esperar a la medianoche.
 */
class BitacoraController extends Controller
{
    /** Procesos que se pueden ejecutar a mano: clave => [procedimiento, descripción] */
    private const PROCESOS = [
        'expirar'  => ['sp_expirar_solicitudes', 'Expirar solicitudes vencidas'],
        'avance'   => ['sp_actualizar_avance_obras', 'Recalcular el avance de las obras'],
        'publicar' => ['sp_publicar_avances', 'Publicar los avances al cliente'],
    ];

    public function index(): View
    {
        return view('admin.bitacora.index', [
            'ultimos'   => VBitacoraProceso::orderBy('proceso')->get(),
            'historial' => BitacoraProceso::orderByDesc('id_bitacora')->limit(50)->get(),
            'procesos'  => collect(self::PROCESOS)->map(fn ($p) => $p[1]),
        ]);
    }

    public function ejecutar(Request $request): RedirectResponse
    {
        $datos = $request->validate(['proceso' => ['required', Rule::in(array_keys(self::PROCESOS))]]);

        [$procedimiento, $descripcion] = self::PROCESOS[$datos['proceso']];

        // El nombre viene de la lista fija de arriba, nunca del usuario
        DB::statement("CALL {$procedimiento}()");

        return back()->with('ok', "Proceso ejecutado: {$descripcion}. Revisa el resultado en la bitácora.");
    }
}
