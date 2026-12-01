<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegistroClienteRequest;
use App\Http\Requests\Auth\RegistroEntidadRequest;
use App\Http\Requests\Auth\RegistroGoogleRequest;
use App\Models\Cliente;
use App\Models\Entidad;
use App\Models\Usuario;
use App\Support\CuentaGoogle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Sesión de la app móvil con tokens (Laravel Sanctum).
 * Usa las mismas cuentas de t_usuario que la web: un usuario creado en la
 * web entra a la app con el mismo correo y contraseña, y al revés.
 */
class AuthController extends Controller
{
    private const MAX_INTENTOS = 5;
    private const SEGUNDOS_BLOQUEO = 60;

    /** POST /api/v1/auth/login */
    public function login(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'correo'      => ['required', 'email'],
            'password'    => ['required', 'string'],
            'dispositivo' => ['nullable', 'string', 'max:100'],
        ], [
            'correo.required'   => 'Ingresa tu correo electrónico.',
            'correo.email'      => 'El correo no tiene un formato válido.',
            'password.required' => 'Ingresa tu contraseña.',
        ]);

        $correo = strtolower(trim($datos['correo']));

        // Igual que la web: frena los intentos repetidos por correo + IP
        $llave = 'api|' . Str::transliterate($correo . '|' . $request->ip());
        if (RateLimiter::tooManyAttempts($llave, self::MAX_INTENTOS)) {
            throw ValidationException::withMessages([
                'correo' => 'Demasiados intentos. Intenta de nuevo en ' . RateLimiter::availableIn($llave) . ' segundos.',
            ]);
        }

        $usuario = Usuario::where('correo', $correo)->first();
        if (! $usuario || ! Hash::check($datos['password'], $usuario->password_hash)) {
            RateLimiter::hit($llave, self::SEGUNDOS_BLOQUEO);
            throw ValidationException::withMessages(['correo' => 'Correo electrónico o contraseña incorrectos.']);
        }
        RateLimiter::clear($llave);

        // Igual que la web: suspendida o cuenta corporativa aún sin verificar
        if ($motivo = $usuario->motivoAccesoBloqueado()) {
            throw ValidationException::withMessages(['correo' => $motivo]);
        }

        return response()->json($this->conToken($usuario, $datos['dispositivo'] ?? 'app-movil'));
    }

    /**
     * POST /api/v1/auth/registro-cliente
     * Reutiliza RegistroClienteRequest y Cliente::registrar(): las mismas
     * validaciones y el mismo registro que la página web.
     */
    public function registroCliente(RegistroClienteRequest $request): JsonResponse
    {
        $cliente = Cliente::registrar(
            ['correo' => $request->correo, 'password' => $request->password],
            $request->safe()->only(['tipo_persona', 'nombre_razon_social', 'documento', 'telefono']),
            config('obracontrol.version_politica'),
        );

        return response()->json($this->conToken($cliente->usuario, 'app-movil'), 201);
    }

    /**
     * POST /api/v1/auth/google  { id_token, dispositivo? }
     * "Continuar con Google" desde la app. Si el correo ya tiene cuenta, entra
     * (devuelve el token). Si no, responde registro_pendiente con el correo y el
     * nombre, para que la app pida los datos que faltan y llame a google-registro.
     */
    public function google(Request $request): JsonResponse
    {
        $google = $this->cuentaGoogle($request);

        $usuario = Usuario::where('correo', $google['correo'])->first();
        if (! $usuario) {
            return response()->json(['registro_pendiente' => true, ...$google]);
        }

        if ($motivo = $usuario->motivoAccesoBloqueado()) {
            throw ValidationException::withMessages(['correo' => $motivo]);
        }

        return response()->json($this->conToken($usuario, $request->input('dispositivo', 'app-movil')));
    }

    /**
     * POST /api/v1/auth/google-registro  { id_token, tipo_persona, nombre_razon_social, documento, telefono, password, acepta_politica }
     * Crea la cuenta de cliente con el correo de Google (mismas reglas que el registro normal).
     */
    public function googleRegistro(RegistroGoogleRequest $request): JsonResponse
    {
        $google = $this->cuentaGoogle($request);

        if (Usuario::where('correo', $google['correo'])->exists()) {
            throw ValidationException::withMessages(['correo' => 'Ya existe una cuenta con ese correo. Usa "Continuar con Google" para entrar.']);
        }

        $cliente = Cliente::registrar(
            // La contraseña que eligió: también puede entrar con correo y contraseña
            ['correo' => $google['correo'], 'password' => $request->password],
            $request->safe()->only(['tipo_persona', 'nombre_razon_social', 'documento', 'telefono']),
            config('obracontrol.version_politica'),
        );

        return response()->json($this->conToken($cliente->usuario, 'app-movil'), 201);
    }

    /** Valida el id_token de Google que manda la app. */
    private function cuentaGoogle(Request $request): array
    {
        abort_unless(CuentaGoogle::activo(), 404, 'El acceso con Google no está activado en el servidor.');

        $request->validate(['id_token' => ['required', 'string']], ['id_token.required' => 'Falta la cuenta de Google.']);

        return CuentaGoogle::verificarIdToken($request->string('id_token'))
            ?? throw ValidationException::withMessages(['correo' => 'No pudimos verificar tu cuenta de Google. Inténtalo de nuevo.']);
    }

    /**
     * POST /api/v1/auth/registro-entidad  (multipart: datos + certificado PDF)
     * Igual que la web: RegistroEntidadRequest valida y la entidad queda PENDIENTE.
     * No devuelve token: la cuenta no puede entrar hasta que el super admin la verifique.
     */
    public function registroEntidad(RegistroEntidadRequest $request): JsonResponse
    {
        $entidad = Entidad::solicitarRegistro(
            $request->safe()->only(['correo', 'password', 'razon_social', 'nit', 'telefono_contacto', 'descripcion']),
            $request->file('certificado'),
            config('obracontrol.version_politica'),
        );

        return response()->json([
            'mensaje' => 'Recibimos el registro de «' . $entidad->razon_social . '». El administrador revisará el NIT '
                       . 'y el certificado; cuando la verifique podrás iniciar sesión con tu correo y contraseña.',
            'estado'  => $entidad->estado_verificacion,
        ], 201);
    }

    /**
     * POST /api/v1/auth/olvide-password  { correo }
     * Igual que la web: manda el correo con el enlace para crear una contraseña nueva
     * (el enlace abre la página web). Mismo mensaje exista o no la cuenta.
     */
    public function olvidePassword(Request $request): JsonResponse
    {
        $request->merge(['correo' => strtolower(trim((string) $request->correo))]);
        $request->validate(
            ['correo' => ['required', 'email']],
            ['correo.required' => 'Escribe el correo de tu cuenta.', 'correo.email' => 'El correo no tiene un formato válido.'],
        );

        $estado = \App\Http\Controllers\Auth\RecuperarPasswordController::enviar($request->correo);

        if ($estado === 'ERROR_CORREO') {
            return response()->json(['message' => 'No pudimos enviar el correo en este momento. Inténtalo de nuevo en unos minutos.'], 503);
        }
        if ($estado === \Illuminate\Support\Facades\Password::RESET_THROTTLED) {
            return response()->json(['message' => 'Ya te enviamos un enlace hace poco. Espera un minuto antes de pedir otro.'], 429);
        }

        return response()->json(['mensaje' => 'Si el correo está registrado, te enviamos un enlace para crear una contraseña nueva. '
            . 'Revisa tu bandeja de entrada (y la carpeta de spam).']);
    }

    /** POST /api/v1/auth/logout — revoca solo el token de este teléfono. */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->json(['message' => 'Sesión cerrada.']);
    }

    /** GET /api/v1/me */
    public function me(Request $request): JsonResponse
    {
        return response()->json(Presentador::usuario($request->user()));
    }

    /** PUT /api/v1/cuenta/password — mismas reglas que CuentaController de la web. */
    public function cambiarPassword(Request $request): JsonResponse
    {
        $request->validate([
            'password_actual' => ['required', 'current_password:sanctum'],
            'password'        => ['required', 'string', 'min:8', 'regex:/[A-Za-z]/', 'regex:/[0-9]/',
                                  'confirmed', 'different:password_actual'],
        ], [
            'password_actual.current_password' => 'La contraseña actual no es correcta.',
            'password.regex'                   => 'La contraseña debe incluir letras y números.',
            'password.different'               => 'La nueva contraseña debe ser diferente de la actual.',
        ]);

        $request->user()->cambiarPassword($request->password);

        return response()->json(['message' => 'Tu contraseña se cambió correctamente.']);
    }

    /** POST /api/v1/cuenta/politica — Ley 1581 */
    public function aceptarPolitica(Request $request): JsonResponse
    {
        $request->validate(['acepta_politica' => ['accepted']], [
            'acepta_politica.accepted' => 'Debes aceptar la política de tratamiento de datos.',
        ]);
        $request->user()->aceptarPolitica(config('obracontrol.version_politica'));

        return response()->json(['message' => 'Gracias. Ya puedes usar ObraControl.']);
    }

    /** PUT /api/v1/cuenta/perfil — el cliente actualiza nombre y teléfono (igual que la web). */
    public function actualizarPerfil(Request $request): JsonResponse
    {
        $cliente = $request->user()->cliente;
        abort_if($cliente === null, 403, 'Solo los clientes editan estos datos desde la app.');

        $request->merge(['telefono' => preg_replace('/[\s\-().]/', '', (string) $request->telefono)]);
        $datos = $request->validate([
            'nombre_razon_social' => ['required', 'string', 'max:100'],
            'telefono'            => ['required', 'regex:/^(\+57)?[0-9]{7,10}$/'],
        ], [
            'telefono.regex' => 'El teléfono debe tener entre 7 y 10 números (puede empezar por +57).',
        ]);
        $cliente->update($datos);

        return response()->json(Presentador::usuario($request->user()->fresh()));
    }

    private function conToken(Usuario $usuario, string $dispositivo): array
    {
        return [
            'token'   => $usuario->createToken($dispositivo)->plainTextToken,
            'usuario' => Presentador::usuario($usuario),
        ];
    }
}
