<?php

namespace Tests\Feature;

use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

/** Las secciones del menú abren para su rol y no para los demás. */
class SeccionesMenuTest extends TestCase
{
    use DatabaseTransactions;

    private const SECCIONES = [
        'cliente'    => ['obras', 'cotizaciones', 'novedades', 'resenas', 'ayuda'],
        'entidad'    => ['mis-cotizaciones', 'novedades', 'resenas', 'reportes', 'ayuda'],
        'trabajador' => ['obras', 'novedades', 'perfil', 'ayuda'],
        'admin'      => ['solicitudes', 'obras', 'resenas', 'reportes', 'ayuda'],
    ];

    private function cuenta(string $correo): Usuario
    {
        $usuario = Usuario::where('correo', $correo)->first();
        if (! $usuario) {
            $this->markTestSkipped("La base de pruebas no tiene la cuenta de ejemplo {$correo}.");
        }
        $usuario->forceFill(['debe_cambiar_password' => false])->save();
        $usuario->aceptarPolitica('1.0');

        return $usuario->fresh();
    }

    public function test_cada_rol_abre_sus_secciones(): void
    {
        $cuentas = [
            'cliente' => 'camila@demo.co', 'entidad' => 'andina@demo.co',
            'trabajador' => 'laura@demo.co', 'admin' => 'admin@demo.co',
        ];
        foreach ($cuentas as $panel => $correo) {
            $this->actingAs($this->cuenta($correo));
            foreach (self::SECCIONES[$panel] as $seccion) {
                $this->get("/{$panel}/{$seccion}")->assertOk();
            }
        }
    }

    public function test_otro_cliente_no_ve_obras_ajenas(): void
    {
        $this->post('/registro/cliente', [
            'tipo_persona' => 'NATURAL', 'nombre_razon_social' => 'Nueva Persona', 'documento' => '1099888777',
            'telefono' => '3001112233', 'correo' => 'nueva@correo.com', 'password' => 'Clave12345', 'acepta_politica' => '1',
        ]);

        foreach (['obras' => 'Todavía no hay obras', 'cotizaciones' => 'Todavía no hay cotizaciones', 'novedades' => 'No hay novedades'] as $ruta => $texto) {
            $this->get("/cliente/{$ruta}")->assertOk()->assertSee($texto)->assertDontSee('Camila');
        }
    }

    public function test_un_cliente_no_entra_a_las_secciones_de_otros_roles(): void
    {
        $this->actingAs($this->cuenta('camila@demo.co'));
        $this->get('/admin/reportes')->assertForbidden();
        $this->get('/entidad/reportes')->assertForbidden();
        $this->get('/trabajador/obras')->assertForbidden();
    }
}
