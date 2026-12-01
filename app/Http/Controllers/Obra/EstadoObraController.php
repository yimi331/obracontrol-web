<?php

namespace App\Http\Controllers\Obra;

use App\Http\Controllers\Controller;
use App\Models\Obra;
use Illuminate\Http\RedirectResponse;

/**
 * Ciclo de vida de la obra:
 * EN_EJECUCION → (líder) FINALIZADA_LIDER → (entidad) APROBADA_ENTIDAD
 *              → (cliente) APROBADA_CLIENTE → (entidad) CERRADA
 * La Policy decide quién; la base de datos valida el orden y que no queden
 * novedades del cliente abiertas al cerrar.
 */
class EstadoObraController extends Controller
{
    public function finalizar(Obra $obra): RedirectResponse
    {
        $this->authorize('finalizar', $obra);
        $obra->finalizar();

        return back()->with('ok', 'Marcaste la obra como terminada. La entidad la revisará.');
    }

    public function aprobarComoEntidad(Obra $obra): RedirectResponse
    {
        $this->authorize('aprobarComoEntidad', $obra);
        $obra->aprobarPorEntidad();

        return back()->with('ok', 'Aprobaste el trabajo. Ahora el cliente debe recibir la obra.');
    }

    public function aprobarComoCliente(Obra $obra): RedirectResponse
    {
        $this->authorize('aprobarComoCliente', $obra);
        $obra->aprobarPorCliente();

        return back()->with('ok', 'Recibiste la obra. La entidad hará el cierre formal.');
    }

    public function cerrar(Obra $obra): RedirectResponse
    {
        $this->authorize('cerrar', $obra);
        $obra->cerrar();

        return back()->with('ok', 'La obra quedó cerrada. El cliente ya puede calificarla.');
    }
}
