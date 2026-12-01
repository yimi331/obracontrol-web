<?php

namespace App\Http\Controllers\Cliente;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PerfilController extends Controller
{
    public function edit(Request $request): View
    {
        return view('cliente.perfil', ['cliente' => $request->user()->cliente]);
    }

    /**
     * Actualiza nombre y teléfono. El documento y el tipo de persona no se cambian
     * desde aquí: identifican al cliente (si hay un error, lo corrige el super admin).
     */
    public function update(Request $request): RedirectResponse
    {
        $request->merge(['telefono' => preg_replace('/[\s\-().]/', '', (string) $request->telefono)]);

        $datos = $request->validate([
            'nombre_razon_social' => ['required', 'string', 'max:100'],
            'telefono'            => ['required', 'regex:/^(\+57)?[0-9]{7,10}$/'],
        ], [
            'telefono.regex' => 'El teléfono debe tener entre 7 y 10 números (puede empezar por +57).',
        ]);

        $request->user()->cliente->update($datos);

        return back()->with('ok', 'Tus datos se actualizaron.');
    }
}
