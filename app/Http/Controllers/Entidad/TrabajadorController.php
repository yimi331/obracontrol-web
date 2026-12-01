<?php

namespace App\Http\Controllers\Entidad;

use App\Http\Controllers\Controller;
use App\Models\Trabajador;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

/**
 * La entidad registra, edita y retira a sus trabajadores.
 * Al registrar uno se le crea la cuenta con una contraseña generada,
 * que se muestra UNA sola vez para entregársela al trabajador.
 */
class TrabajadorController extends Controller
{
    public function index(Request $request): View
    {
        return view('entidad.trabajadores.index', [
            'trabajadores' => $request->user()->entidad->trabajadores()
                ->with('usuario')->orderBy('estado')->orderBy('nombre')->get(),
        ]);
    }

    public function create(): View
    {
        return view('entidad.trabajadores.form', ['trabajador' => new Trabajador()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['correo' => strtolower(trim((string) $request->correo))]);

        $datos = $request->validate([
            'nombre'   => ['required', 'string', 'max:80'],
            'correo'   => ['required', 'email', 'max:100', Rule::unique('t_usuario', 'correo')],
            'foto'     => ['required', 'image', 'max:10240'],
            'es_lider' => ['nullable', 'boolean'],
        ]);

        $disco = config('filesystems.archivos', 'public');
        $foto  = $request->file('foto')->store('trabajadores', $disco);

        try {
            $resultado = Trabajador::crearConCuenta($request->user()->entidad, [
                'nombre'   => $datos['nombre'],
                'correo'   => $datos['correo'],
                'foto_url' => $foto,
                'es_lider' => $request->boolean('es_lider'),
            ]);
        } catch (Throwable $e) {
            Storage::disk($disco)->delete($foto);   // no dejar la foto si no se creó
            throw $e;
        }

        // La contraseña viaja en la sesión solo hasta la siguiente página
        return redirect()->route('entidad.trabajadores.index')
            ->with('ok', "Trabajador {$resultado['trabajador']->nombre} registrado.")
            ->with('cuenta_nueva', [
                'correo'   => $datos['correo'],
                'password' => $resultado['password'],
            ]);
    }

    public function edit(Trabajador $trabajador): View
    {
        $this->authorize('update', $trabajador);

        return view('entidad.trabajadores.form', compact('trabajador'));
    }

    public function update(Request $request, Trabajador $trabajador): RedirectResponse
    {
        $this->authorize('update', $trabajador);

        $datos = $request->validate([
            'nombre'   => ['required', 'string', 'max:80'],
            'foto'     => ['nullable', 'image', 'max:10240'],
            'es_lider' => ['nullable', 'boolean'],
        ]);

        $cambios = ['nombre' => $datos['nombre'], 'es_lider' => $request->boolean('es_lider')];

        if ($request->hasFile('foto')) {
            $disco = config('filesystems.archivos', 'public');
            Storage::disk($disco)->delete($trabajador->foto_url);
            $cambios['foto_url'] = $request->file('foto')->store('trabajadores', $disco);
        }

        $trabajador->update($cambios);

        return redirect()->route('entidad.trabajadores.index')->with('ok', 'Trabajador actualizado.');
    }

    /** Retira al trabajador y suspende su cuenta. Su historial se conserva. */
    public function retirar(Trabajador $trabajador): RedirectResponse
    {
        $this->authorize('retirar', $trabajador);

        $trabajador->retirar();

        return back()->with('ok', "{$trabajador->nombre} fue retirado y ya no puede iniciar sesión.");
    }
}
