<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegistroClienteRequest;
use App\Http\Requests\Auth\RegistroEntidadRequest;
use App\Models\Cliente;
use App\Models\Entidad;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class RegistroController extends Controller
{
    /**
     * Muestra la página de registro (cliente y corporativo en la misma página).
     */
    public function create(): View
    {
        return view('auth.registro');
    }

    /**
     * Registra un cliente. Cuando este método se ejecuta, RegistroClienteRequest
     * ya validó y limpió los datos; si algo estaba mal, el usuario ya volvió al formulario.
     */
    public function storeCliente(RegistroClienteRequest $request): RedirectResponse
    {
        $cliente = Cliente::registrar(
            ['correo' => $request->correo, 'password' => $request->password],
            $request->safe()->only(['tipo_persona', 'nombre_razon_social', 'documento', 'telefono']),
            config('obracontrol.version_politica'),
        );

        return $this->entrar($request, $cliente->usuario, '¡Bienvenido a ObraControl! Tu cuenta quedó creada.');
    }

    /**
     * Registra una entidad (cuenta corporativa) y la manda directo a revisión (PENDIENTE).
     * NO inicia sesión: la cuenta no puede entrar hasta que el super admin revise
     * el NIT y el certificado y la verifique (lo controla Usuario::motivoAccesoBloqueado).
     */
    public function storeEntidad(RegistroEntidadRequest $request): RedirectResponse
    {
        Entidad::solicitarRegistro(
            $request->safe()->only(['correo', 'password', 'razon_social', 'nit', 'telefono_contacto', 'descripcion']),
            $request->file('certificado'),
            config('obracontrol.version_politica'),
        );

        return redirect()->route('login')->with('ok',
            'Recibimos el registro de tu empresa. El administrador revisará el NIT y el certificado; '
            . 'cuando la verifique podrás iniciar sesión con tu correo y contraseña.');
    }

    /**
     * Inicia sesión con la cuenta recién creada y lleva al panel de su rol.
     */
    private function entrar(Request $request, Usuario $usuario, string $mensaje): RedirectResponse
    {
        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()->route($usuario->rutaInicio())->with('ok', $mensaje);
    }
}
