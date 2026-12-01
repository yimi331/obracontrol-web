<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Entidad;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Super admin en la app: revisa las empresas registradas y las verifica o rechaza.
 * Misma lógica que Admin\EntidadController de la web (solo se deciden las PENDIENTES).
 */
class AdminEntidadController extends Controller
{
    /** GET /api/v1/admin/entidades?estado=PENDIENTE|VERIFICADA|RECHAZADA|TODAS */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'estado' => ['nullable', Rule::in(['TODAS', Entidad::BORRADOR, Entidad::PENDIENTE, Entidad::VERIFICADA, Entidad::RECHAZADA])],
        ]);
        $estado = $request->query('estado', Entidad::PENDIENTE);

        $entidades = Entidad::query()
            ->when($estado !== 'TODAS', fn ($q) => $q->where('estado_verificacion', $estado))
            ->with('administrador')
            ->orderBy('razon_social')
            ->get();

        return response()->json([
            'data'       => $entidades->map(fn (Entidad $e) => self::presentar($e))->values(),
            'pendientes' => Entidad::pendientes()->count(),
        ]);
    }

    /** POST /api/v1/admin/entidades/{entidad}/verificar */
    public function verificar(Entidad $entidad): JsonResponse
    {
        $this->exigirPendiente($entidad);
        $entidad->verificar();

        return response()->json([
            'mensaje' => "{$entidad->razon_social} quedó verificada. Ya puede iniciar sesión y recibir solicitudes.",
            'data'    => self::presentar($entidad),
        ]);
    }

    /** POST /api/v1/admin/entidades/{entidad}/rechazar  { motivo } */
    public function rechazar(Request $request, Entidad $entidad): JsonResponse
    {
        $datos = $request->validate(
            ['motivo' => ['required', 'string', 'max:300']],
            ['motivo.required' => 'Escribe el motivo del rechazo.', 'motivo.max' => 'El motivo no puede pasar de 300 caracteres.'],
        );
        $this->exigirPendiente($entidad);
        $entidad->rechazar($datos['motivo']);

        return response()->json([
            'mensaje' => "{$entidad->razon_social} fue rechazada. La empresa verá el motivo y podrá corregir.",
            'data'    => self::presentar($entidad),
        ]);
    }

    private function exigirPendiente(Entidad $entidad): void
    {
        abort_if($entidad->estado_verificacion !== Entidad::PENDIENTE, 422,
            'Solo se deciden empresas que pidieron la verificación (pendientes).');
    }

    private static function presentar(Entidad $e): array
    {
        return [
            'id_entidad'        => $e->id_entidad,
            'razon_social'      => $e->razon_social,
            'nit'               => $e->nit,
            'telefono_contacto' => $e->telefono_contacto,
            'descripcion'       => $e->descripcion,
            'correo'            => $e->administrador?->correo,
            'estado'            => $e->estado_verificacion,
            'motivo_rechazo'    => $e->motivo_rechazo,
            'certificado_url'   => Presentador::url($e->certificado_url),
            'fecha_registro'    => Presentador::fechaHora($e->administrador?->fecha_registro),
        ];
    }
}
