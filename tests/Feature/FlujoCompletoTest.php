<?php

namespace Tests\Feature;

use App\Models\Actividad;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Cronograma;
use App\Models\Entidad;
use App\Models\Novedad;
use App\Models\Obra;
use App\Models\Rol;
use App\Models\Solicitud;
use App\Models\SolicitudEntidad;
use App\Models\Trabajador;
use App\Models\Usuario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Recorre la vida completa de una obra con los 5 roles, por HTTP (como un navegador),
 * contra la base real con sus triggers y procedimientos.
 */
class FlujoCompletoTest extends TestCase
{
    // Sin DatabaseTransactions: los procedimientos hacen COMMIT propio y romperían
    // la transacción de la prueba. Cada ejecución usa datos únicos ($s).

    private int $n = 0;

    /** Los procedimientos hacen COMMIT propio, así que algunos datos quedan guardados:
     *  cada ejecución usa correos, documentos y NIT distintos para no chocar. */
    private string $s;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->s = strtolower(\Illuminate\Support\Str::random(6));
    }

    private function nit(): string
    {
        return '9' . random_int(10000000, 99999999) . '-' . random_int(0, 9);
    }

    private function usuario(string $rol, array $extra = []): Usuario
    {
        $this->n++;
        return Usuario::create(array_merge([
            'correo' => "u{$this->n}@{$this->s}.com", 'password_hash' => 'Clave12345', 'id_rol' => Rol::idDe($rol),
            'acepta_tratamiento_datos' => true, 'fecha_aceptacion_datos' => now(), 'version_politica' => '1.0',
        ], $extra));
    }

    private function cliente(): Usuario
    {
        $u = $this->usuario(Rol::CLIENTE);
        Cliente::create(['id_usuario' => $u->id_usuario, 'tipo_persona' => 'NATURAL', 'nombre_razon_social' => "Cliente {$this->n}",
                         'documento' => (string) random_int(10000000, 9999999999), 'telefono' => '3001234567']);
        return $u->fresh();
    }

    private function entidadVerificada(string $nit): Usuario
    {
        $u = $this->usuario(Rol::ADMIN_ENTIDAD);
        $e = Entidad::create(['id_usuario_admin' => $u->id_usuario, 'razon_social' => "Entidad {$this->n}", 'nit' => $nit,
                              'certificado_url' => 'c.pdf', 'descripcion' => 'x', 'telefono_contacto' => '6012345678']);
        $e->enviarAVerificacion();
        $e->verificar();
        return $u->fresh();
    }

    private function trabajadorDe(Usuario $adminEntidad, bool $lider): Usuario
    {
        $usuario = Trabajador::crearConCuenta($adminEntidad->entidad, [
            'correo' => 't' . (++$this->n) . "@{$this->s}.com", 'nombre' => "Trabajador {$this->n}", 'foto_url' => 'f.jpg', 'es_lider' => $lider,
        ])['trabajador']->usuario;
        $usuario->cambiarPassword('Clave12345');   // completa la cuenta (si no, el middleware lo frena antes)
        $usuario->aceptarPolitica('1.0');

        return $usuario->fresh();
    }

    public function test_vida_completa_de_una_obra(): void
    {
        $admin = $this->usuario(Rol::SUPER_ADMIN);

        // ---------- 1. La entidad se registra con su certificado y queda en revisión ----------
        $this->post('/registro/entidad', [
            'razon_social' => 'Constructora Uno', 'nit' => $this->nit(), 'telefono_contacto' => '6011112222',
            'descripcion' => 'Obras civiles y remodelaciones en Bogotá',
            'certificado' => UploadedFile::fake()->create('certificado.pdf', 200, 'application/pdf'),
            'correo' => "admin@{$this->s}.com", 'password' => 'Clave12345', 'acepta_politica' => '1',
        ])->assertRedirect('/login');
        $this->assertGuest();
        $adminEntidad = Usuario::where('correo', "admin@{$this->s}.com")->first();
        $entidad = $adminEntidad->entidad;
        $this->assertSame('PENDIENTE', $entidad->fresh()->estado_verificacion);

        // Mientras está en revisión no puede iniciar sesión
        $this->post('/login', ['correo' => "admin@{$this->s}.com", 'password' => 'Clave12345'])->assertSessionHasErrors('correo');
        $this->assertGuest();

        // ---------- 2. El super admin la verifica ----------
        $this->actingAs($admin);
        $this->get('/admin/entidades')->assertOk()->assertSee('Constructora Uno');
        $this->get("/admin/entidades/{$entidad->id_entidad}")->assertOk()->assertSee('Abrir certificado');
        $this->post("/admin/entidades/{$entidad->id_entidad}/verificar")->assertSessionHas('ok');
        $this->assertTrue($entidad->fresh()->estaVerificada());

        // ---------- 3. La entidad registra un líder y un apoyo ----------
        $this->actingAs($adminEntidad->fresh());
        $this->post('/entidad/trabajadores', [
            'nombre' => 'Luis Líder', 'correo' => "lider@{$this->s}.com", 'foto' => UploadedFile::fake()->image('l.jpg'), 'es_lider' => '1',
        ])->assertRedirect('/entidad/trabajadores')->assertSessionHas('cuenta_nueva');
        $clave = session('cuenta_nueva')['password'];
        $this->get('/entidad/trabajadores')->assertSee($clave);   // se muestra una vez
        $this->get('/entidad/trabajadores')->assertDontSee($clave);   // y ya no

        $this->post('/entidad/trabajadores', [
            'nombre' => 'Pedro Apoyo', 'correo' => "apoyo@{$this->s}.com", 'foto' => UploadedFile::fake()->image('p.jpg'),
        ]);
        $lider = Usuario::where('correo', "lider@{$this->s}.com")->first();
        $apoyo = Usuario::where('correo', "apoyo@{$this->s}.com")->first();
        Storage::disk('public')->assertExists($lider->trabajador->foto_url);
        $this->post('/logout');

        // ---------- 4. El líder entra: cambia la contraseña y acepta la política ----------
        $this->post('/login', ['correo' => "lider@{$this->s}.com", 'password' => $clave])->assertRedirect('/trabajador');
        $this->get('/trabajador')->assertRedirect('/cuenta/password');
        $this->put('/cuenta/password', ['password_actual' => 'mala', 'password' => 'Nueva1234', 'password_confirmation' => 'Nueva1234'])
             ->assertSessionHasErrors(['password_actual' => 'La contraseña actual no es correcta.']);
        $this->put('/cuenta/password', ['password_actual' => $clave, 'password' => 'Nueva1234', 'password_confirmation' => 'Nueva1234'])
             ->assertRedirect('/trabajador');
        $this->get('/trabajador')->assertRedirect('/cuenta/politica');
        $this->post('/cuenta/politica', ['acepta_politica' => '1'])->assertRedirect('/trabajador');
        $this->get('/trabajador')->assertOk()->assertSee('Luis Líder');
        $this->post('/logout');
        $apoyo->cambiarPassword('Nueva1234');
        $apoyo->aceptarPolitica('1.0');

        // ---------- 5. El cliente crea la solicitud y la envía ----------
        $cliente = $this->cliente();
        $this->actingAs($cliente);
        $this->post('/cliente/solicitudes', [
            'tipo_obra' => 'Remodelación de cocina', 'descripcion' => 'Cambiar enchape y mesón', 'presupuesto_estimado' => 15000000,
            'direccion_obra' => 'Cra 1 # 2-3', 'archivos' => [UploadedFile::fake()->image('cocina.jpg')],
        ])->assertSessionHasNoErrors();
        $solicitud = $cliente->cliente->solicitudes()->first();
        $this->assertSame(1, $solicitud->adjuntos()->count());
        $this->get("/cliente/solicitudes/{$solicitud->id_solicitud}")->assertOk()->assertSee('Constructora Uno')->assertSee('BORRADOR');
        $this->post("/cliente/solicitudes/{$solicitud->id_solicitud}/enviar", ['entidades' => [$entidad->id_entidad]])
             ->assertSessionHas('ok', 'Solicitud enviada a 1 entidad.');
        $this->assertSame('ABIERTA', $solicitud->fresh()->estado_actual);
        $this->put("/cliente/solicitudes/{$solicitud->id_solicitud}", ['tipo_obra' => 'x', 'descripcion' => 'x', 'presupuesto_estimado' => 1, 'direccion_obra' => 'x'])
             ->assertForbidden();   // ya enviada: no se edita

        // ---------- 6. La entidad acepta y cotiza; el cliente rechaza y luego acepta la v2 ----------
        $envio = SolicitudEntidad::where('id_solicitud', $solicitud->id_solicitud)->first();
        $this->actingAs($adminEntidad->fresh());
        $this->get('/entidad/solicitudes')->assertOk()->assertSee('Remodelación de cocina');
        $this->post("/entidad/solicitudes/{$envio->id_solicitud_entidad}/aprobar")->assertRedirect("/entidad/solicitudes/{$envio->id_solicitud_entidad}/cotizacion");
        $this->get("/entidad/solicitudes/{$envio->id_solicitud_entidad}/cotizacion")->assertOk()->assertSee('Cemento gris');
        $this->post("/entidad/solicitudes/{$envio->id_solicitud_entidad}/cotizacion", [
            'plazo_estimado' => 30, 'tipo_plazo' => 'HABILES',
            'items' => [
                ['id_material' => 2, 'detalle' => '', 'cantidad' => 10, 'valor_unitario' => 32000],
                ['id_material' => '', 'detalle' => '', 'cantidad' => '', 'valor_unitario' => ''],   // fila vacía: se ignora
                ['id_material' => 7, 'detalle' => '', 'cantidad' => 5, 'valor_unitario' => 120000],
            ],
        ])->assertSessionHas('ok', 'Cotización versión 1 enviada por $ 920.000.');
        // «Otro» sin detalle: lo frena el trigger y el mensaje llega al usuario
        $this->actingAs($cliente);
        $cot1 = Cotizacion::where('id_solicitud_entidad', $envio->id_solicitud_entidad)->first();
        $this->get("/cliente/cotizaciones/{$cot1->id_cotizacion}")->assertOk()->assertSee('920.000');
        $this->post("/cliente/cotizaciones/{$cot1->id_cotizacion}/rechazar", ['motivo' => 'Muy cara'])->assertSessionHas('ok');
        $this->assertSame('RECHAZADA', $cot1->fresh()->estado);

        $this->actingAs($adminEntidad->fresh());
        $this->get("/entidad/solicitudes/{$envio->id_solicitud_entidad}/cotizacion")->assertOk()->assertSee('Muy cara');
        $this->from("/entidad/solicitudes/{$envio->id_solicitud_entidad}/cotizacion")
             ->post("/entidad/solicitudes/{$envio->id_solicitud_entidad}/cotizacion", [
                 'plazo_estimado' => 25, 'tipo_plazo' => 'CALENDARIO', 'items' => [['id_material' => 1, 'cantidad' => 1, 'valor_unitario' => 800000]],
             ])->assertSessionHas('error', 'El material «Otro» exige escribir el detalle');
        $this->post("/entidad/solicitudes/{$envio->id_solicitud_entidad}/cotizacion", [
            'plazo_estimado' => 25, 'tipo_plazo' => 'CALENDARIO', 'items' => [['id_material' => 1, 'detalle' => 'Enchape', 'cantidad' => 1, 'valor_unitario' => 800000]],
        ])->assertSessionHas('ok');
        $cot2 = Cotizacion::where('id_solicitud_entidad', $envio->id_solicitud_entidad)->where('version', 2)->first();

        $this->actingAs($cliente);
        $this->post("/cliente/cotizaciones/{$cot2->id_cotizacion}/aceptar")->assertSessionHas('ok');
        $this->assertSame('ACEPTADA', $cot2->fresh()->estado);
        $this->assertSame('ACEPTADA', $solicitud->fresh()->estado_actual);

        // ---------- 7. La entidad crea la obra ----------
        $this->actingAs($adminEntidad->fresh());
        $this->get('/entidad')->assertOk()->assertSee('Crear la obra');
        $this->post("/entidad/cotizaciones/{$cot2->id_cotizacion}/obra", [
            'id_lider' => $apoyo->trabajador->id_trabajador, 'fecha_inicio' => now()->toDateString(), 'fecha_fin_estimada' => now()->addDays(30)->toDateString(),
        ])->assertSessionHasErrors(['id_lider' => 'Elige un trabajador activo que pueda ser líder.']);
        $this->post("/entidad/cotizaciones/{$cot2->id_cotizacion}/obra", [
            'id_lider' => $lider->trabajador->id_trabajador, 'fecha_inicio' => now()->toDateString(), 'fecha_fin_estimada' => now()->addDays(30)->toDateString(),
        ]);
        $obra = Obra::where('id_cotizacion', $cot2->id_cotizacion)->firstOrFail();
        $this->get("/obras/{$obra->id_obra}")->assertOk()->assertSee('Armar el cronograma')->assertDontSee('Registrar avance');

        // ---------- 8. La entidad arma y publica el cronograma ----------
        $this->post("/obras/{$obra->id_obra}/cronogramas");
        $cron = Cronograma::where('id_obra', $obra->id_obra)->firstOrFail();
        $this->get("/cronogramas/{$cron->id_cronograma}/editar")->assertOk()->assertSee('Agregar actividad');
        $this->post("/cronogramas/{$cron->id_cronograma}/actividades", ['nombre' => 'Demolición', 'fecha_inicio' => now()->addDays(40)->toDateString(), 'fecha_fin' => now()->addDays(41)->toDateString()])
             ->assertSessionHas('error');   // fuera del periodo de la obra: lo frena el trigger
        $this->post("/cronogramas/{$cron->id_cronograma}/actividades", ['nombre' => 'Demolición', 'fecha_inicio' => now()->toDateString(), 'fecha_fin' => now()->addDays(3)->toDateString()])
             ->assertSessionHas('ok');
        $actividad = Actividad::where('id_cronograma', $cron->id_cronograma)->first();
        $this->post("/cronogramas/{$cron->id_cronograma}/publicar")->assertSessionHas('error', 'Hay actividades sin trabajador RESPONSABLE');
        $this->post("/actividades/{$actividad->id_actividad}/trabajadores", ['id_trabajador' => $apoyo->trabajador->id_trabajador, 'rol_en_actividad' => 'RESPONSABLE'])->assertSessionHas('ok');
        $this->post("/actividades/{$actividad->id_actividad}/trabajadores", ['id_trabajador' => $lider->trabajador->id_trabajador, 'rol_en_actividad' => 'RESPONSABLE'])
             ->assertSessionHas('error', 'Ese registro ya existe: hay un dato repetido.');   // solo un responsable
        $this->post("/actividades/{$actividad->id_actividad}/trabajadores", ['id_trabajador' => $lider->trabajador->id_trabajador, 'rol_en_actividad' => 'APOYO'])->assertSessionHas('ok');
        $this->post("/cronogramas/{$cron->id_cronograma}/publicar")->assertRedirect("/obras/{$obra->id_obra}");
        $this->assertSame('PUBLICADO', $cron->fresh()->estado);

        // ---------- 9. El apoyo ve su actividad pero no registra avances ----------
        $this->actingAs($apoyo->fresh());
        $this->get('/trabajador')->assertOk()->assertSee('Demolición');
        $this->get("/obras/{$obra->id_obra}")->assertOk()->assertDontSee('Registrar avance');
        $this->post("/actividades/{$actividad->id_actividad}/avances", ['titulo' => 'x', 'archivos' => [UploadedFile::fake()->image('a.jpg')]])->assertForbidden();

        // ---------- 10. El líder registra avance y completa la actividad ----------
        $this->actingAs($lider->fresh());
        $this->get('/trabajador')->assertOk()->assertSee('Obras que lideras');
        $this->get("/obras/{$obra->id_obra}")->assertOk()->assertSee('Registrar avance');
        $this->post("/actividades/{$actividad->id_actividad}/completar")
             ->assertSessionHas('error', 'La actividad no puede completarse sin al menos un avance con evidencia');
        $this->post("/actividades/{$actividad->id_actividad}/avances", ['titulo' => 'Demolición día 1', 'archivos' => [UploadedFile::fake()->image('d1.jpg')]])
             ->assertSessionHas('ok', 'Avance 1 registrado en «Demolición».');
        $this->post("/actividades/{$actividad->id_actividad}/completar")->assertSessionHas('ok');
        $this->assertSame('COMPLETADA', $actividad->fresh()->estado);

        // El cliente aún no ve el avance: se publica en el proceso nocturno
        $this->actingAs($cliente);
        $this->get("/obras/{$obra->id_obra}")->assertOk()->assertDontSee('Demolición día 1');
        $this->actingAs($admin);
        $this->post('/admin/bitacora/ejecutar', ['proceso' => 'avance'])->assertSessionHas('ok');
        $this->post('/admin/bitacora/ejecutar', ['proceso' => 'publicar'])->assertSessionHas('ok');
        $this->get('/admin/bitacora')->assertOk()->assertSee('PUBLICAR_AVANCES')->assertSee('1 avance(s) publicado(s)');
        $this->actingAs($cliente);
        $this->get("/obras/{$obra->id_obra}")->assertOk()->assertSee('Demolición día 1')->assertSee('100%');

        // ---------- 11. Novedades ----------
        $this->actingAs($lider->fresh());
        $this->post("/obras/{$obra->id_obra}/novedades", ['tipo_novedad' => 'CLIMA', 'descripcion' => 'Lluvia', 'dias_solicitados' => 3])
             ->assertSessionHasErrors('archivos');   // CLIMA requiere adjunto
        $this->post("/obras/{$obra->id_obra}/novedades", ['tipo_novedad' => 'CLIMA', 'descripcion' => 'Lluvia fuerte', 'dias_solicitados' => 3,
                                                          'archivos' => [UploadedFile::fake()->image('lluvia.jpg')]])->assertSessionHas('ok');
        $this->post("/obras/{$obra->id_obra}/novedades", ['tipo_novedad' => 'FALTA_MATERIAL', 'descripcion' => 'Falta cemento'])->assertSessionHas('ok');
        $extension = Novedad::where('id_obra', $obra->id_obra)->where('tipo_novedad', 'CLIMA')->first();
        $interna   = Novedad::where('id_obra', $obra->id_obra)->where('tipo_novedad', 'FALTA_MATERIAL')->first();

        $this->actingAs($cliente);
        $this->get("/obras/{$obra->id_obra}")->assertSee('Lluvia fuerte')->assertDontSee('Falta cemento');   // la interna no la ve
        $this->post("/novedades/{$extension->id_novedad}/decision-cliente", ['decision' => 'APROBADA', 'observacion' => 'Ok'])->assertForbidden();   // primero la entidad
        $this->post("/obras/{$obra->id_obra}/novedades", ['tipo_novedad' => 'FALTA_MATERIAL', 'descripcion' => 'x'])
             ->assertSessionHas('error', 'El tipo FALTA_MATERIAL no lo puede registrar el cliente');   // tipo del líder (trigger)
        $this->post("/obras/{$obra->id_obra}/novedades", ['tipo_novedad' => 'OTRO', 'descripcion' => '¿Cuándo llega el mesón?'])->assertSessionHas('ok');
        $informativa = Novedad::where('id_obra', $obra->id_obra)->where('tipo_novedad', 'OTRO')->first();

        $this->actingAs($adminEntidad->fresh());
        $this->post("/novedades/{$extension->id_novedad}/decision-entidad", ['decision' => 'APROBADA', 'observacion' => 'De acuerdo'])->assertSessionHas('ok');
        $this->post("/novedades/{$interna->id_novedad}/decision-entidad", ['decision' => 'APROBADA', 'observacion' => 'Se compra'])->assertSessionHas('ok');
        $this->post("/novedades/{$informativa->id_novedad}/cerrar", ['observacion' => 'Llega el lunes'])->assertSessionHas('ok');

        $this->actingAs($cliente);
        $finAntes = $obra->fresh()->fecha_fin_estimada;
        $this->post("/novedades/{$extension->id_novedad}/decision-cliente", ['decision' => 'APROBADA', 'observacion' => 'Entendido'])
             ->assertSessionHas('ok', 'Aprobaste la extensión: la obra tiene 3 días más.');
        $this->assertTrue($obra->fresh()->fecha_fin_estimada->equalTo($finAntes->copy()->addDays(3)));
        $this->assertSame(['APROBADA', 'APROBADA', 'CERRADA'], [$extension->fresh()->estado, $interna->fresh()->estado, $informativa->fresh()->estado]);

        // ---------- 12. Cierre y calificación ----------
        $this->post("/obras/{$obra->id_obra}/finalizar")->assertForbidden();   // el cliente no finaliza
        $this->actingAs($lider->fresh());
        $this->post("/obras/{$obra->id_obra}/finalizar")->assertSessionHas('ok');
        $this->actingAs($adminEntidad->fresh());
        $this->post("/obras/{$obra->id_obra}/aprobar-entidad")->assertSessionHas('ok');
        $this->actingAs($cliente);
        $this->post("/obras/{$obra->id_obra}/aprobar-cliente")->assertSessionHas('ok');
        $this->actingAs($adminEntidad->fresh());
        $this->post("/obras/{$obra->id_obra}/cerrar")->assertSessionHas('ok');
        $this->actingAs($cliente);
        $this->get("/obras/{$obra->id_obra}")->assertSee('Califica la obra');
        $this->post("/obras/{$obra->id_obra}/resena", ['calificacion_estrellas' => 5, 'comentario' => 'Excelente'])->assertSessionHas('ok');
        $this->post("/obras/{$obra->id_obra}/resena", ['calificacion_estrellas' => 1])->assertForbidden();   // una sola vez
        $this->assertSame('CERRADA', $obra->fresh()->estado);
        $this->assertSame('5.0', (string) $entidad->fresh()->calificacion_promedio);

        // ---------- 13. Nueva versión del cronograma (sobre otra obra en ejecución no aplica: ya cerrada) ----------
        $this->actingAs($lider->fresh());
        $this->post("/obras/{$obra->id_obra}/cronogramas")->assertForbidden();   // obra cerrada
    }

    public function test_nadie_ve_lo_ajeno(): void
    {
        $entidadA = $this->entidadVerificada($this->nit());
        $entidadB = $this->entidadVerificada($this->nit());
        $liderA   = $this->trabajadorDe($entidadA, true);
        $otroA    = $this->trabajadorDe($entidadA, false);
        $clienteA = $this->cliente();
        $clienteB = $this->cliente();

        // Arma una obra de clienteA con entidadA
        $sol = Solicitud::create(['id_cliente' => $clienteA->cliente->id_cliente, 'tipo_obra' => 'Obra A', 'descripcion' => 'x', 'presupuesto_estimado' => 1000, 'direccion_obra' => 'x']);
        $sol->enviarA([$entidadA->entidad->id_entidad]);
        $envio = $sol->envios()->first();
        $envio->aprobar();
        $cot = $envio->crearCotizacion(['plazo_estimado' => 5, 'tipo_plazo' => 'HABILES'], [['id_material' => 2, 'cantidad' => 1, 'valor_unitario' => 100]]);
        $cot->aceptar();
        $obra = Obra::create(['id_cotizacion' => $cot->id_cotizacion, 'id_lider' => $liderA->trabajador->id_trabajador,
                              'fecha_inicio' => now()->toDateString(), 'fecha_fin_estimada' => now()->addDays(10)->toDateString()]);

        // Cliente B no ve la solicitud, la cotización ni la obra de A
        $this->actingAs($clienteB);
        $this->get("/cliente/solicitudes/{$sol->id_solicitud}")->assertForbidden();
        $this->get("/cliente/cotizaciones/{$cot->id_cotizacion}")->assertForbidden();
        $this->get("/obras/{$obra->id_obra}")->assertForbidden();

        // Entidad B no ve el envío ni la obra de A, ni edita sus trabajadores
        $this->actingAs($entidadB);
        $this->get("/entidad/solicitudes/{$envio->id_solicitud_entidad}")->assertForbidden();
        $this->get("/obras/{$obra->id_obra}")->assertForbidden();
        $this->get("/entidad/trabajadores/{$liderA->trabajador->id_trabajador}/edit")->assertForbidden();
        $this->post("/entidad/cotizaciones/{$cot->id_cotizacion}/obra", [])->assertForbidden();

        // Un trabajador de A sin actividades en la obra no la ve
        $this->actingAs($otroA);
        $this->get("/obras/{$obra->id_obra}")->assertForbidden();

        // Los roles no cruzan paneles
        $this->actingAs($clienteA);
        $this->get('/entidad')->assertForbidden();
        $this->get('/admin')->assertForbidden();
        $this->actingAs($entidadA);
        $this->get('/cliente')->assertForbidden();

        // El super admin ve todo, pero no actúa en nombre de otros
        $admin = $this->usuario(Rol::SUPER_ADMIN);
        $this->actingAs($admin);
        $this->get("/obras/{$obra->id_obra}")->assertOk();
        $this->post("/obras/{$obra->id_obra}/finalizar")->assertForbidden();
    }

    public function test_paginas_del_super_admin_y_catalogos(): void
    {
        $admin = $this->usuario(Rol::SUPER_ADMIN);
        $this->actingAs($admin);

        foreach (['/admin', '/admin/entidades', '/admin/entidades?estado=TODAS', '/admin/usuarios', '/admin/materiales',
                  '/admin/tipos-novedad', '/admin/tipos-evidencia', '/admin/parametros', '/admin/bitacora',
                  '/admin/materiales/create', '/admin/tipos-novedad/create', '/admin/parametros/MAX_VERSIONES_COTIZACION/edit',
                  '/admin/tipos-novedad/CLIMA/edit', '/admin/tipos-evidencia/FOTO/edit'] as $url) {
            $this->get($url)->assertOk();
        }

        // Material: crear, editar, nombre repetido, borrar uno usado no se puede
        $teja = "Teja {$this->s}";
        $this->post('/admin/materiales', ['nombre' => $teja, 'tipo' => 'MATERIAL', 'unidad_medida' => 'unidad', 'estado' => 'ACTIVO'])->assertRedirect('/admin/materiales');
        $this->from('/admin/materiales/create')->post('/admin/materiales', ['nombre' => $teja, 'tipo' => 'MATERIAL', 'unidad_medida' => 'u', 'estado' => 'ACTIVO'])
             ->assertSessionHasErrors(['nombre' => 'Ya existe un registro con ese valor de el nombre.']);
        $teja = \App\Models\Material::where('nombre', $teja)->first();
        $this->put("/admin/materiales/{$teja->id_material}", ['nombre' => "Teja de barro {$this->s}", 'tipo' => 'MATERIAL', 'unidad_medida' => 'unidad', 'estado' => 'INACTIVO'])->assertRedirect('/admin/materiales');
        $this->assertSame('INACTIVO', $teja->fresh()->estado);
        $this->delete("/admin/materiales/{$teja->id_material}")->assertRedirect('/admin/materiales');

        // «Otro» no se puede desactivar (CHECK de la base)
        $this->from('/admin/materiales/1/edit')->put('/admin/materiales/1', ['nombre' => 'Otro', 'tipo' => 'OTRO', 'unidad_medida' => 'unidad', 'estado' => 'INACTIVO'])
             ->assertSessionHas('error', 'Uno de los datos no cumple el formato o las reglas permitidas.');

        // Tipo de novedad: el código no se cambia al editar; un tipo del cliente con extensión lo frena la base
        $this->post('/admin/tipos-novedad', ['codigo' => 'ROBO_' . strtoupper(preg_replace('/[^a-z]/', '', $this->s) ?: 'X'), 'descripcion' => 'Robo', 'autor_permitido' => 'LIDER', 'es_interna' => '1'])->assertRedirect('/admin/tipos-novedad');
        $this->assertTrue(\App\Models\TipoNovedad::where('codigo', 'like', 'ROBO_%')->latest('codigo')->first()->es_interna);
        $this->from('/admin/tipos-novedad/create')->post('/admin/tipos-novedad', ['codigo' => 'X_Y', 'autor_permitido' => 'CLIENTE', 'permite_extension' => '1'])
             ->assertSessionHas('error');

        // Parámetro: debe ser entero
        $this->from('/admin/parametros/MAX_VERSIONES_COTIZACION/edit')->put('/admin/parametros/MAX_VERSIONES_COTIZACION', ['valor' => 'tres'])
             ->assertSessionHasErrors('valor');
        $this->put('/admin/parametros/MAX_VERSIONES_COTIZACION', ['valor' => '4'])->assertRedirect('/admin/parametros');
        $this->assertSame('4', \App\Models\Parametro::valor('MAX_VERSIONES_COTIZACION'));

        // Usuarios: no se suspende a sí mismo; suspende a otro y ese ya no entra
        $this->post("/admin/usuarios/{$admin->id_usuario}/suspender")->assertSessionHas('error');
        $otro = $this->cliente();
        $this->post("/admin/usuarios/{$otro->id_usuario}/suspender")->assertSessionHas('ok');
        $this->post('/logout');
        $this->post('/login', ['correo' => $otro->correo, 'password' => 'Clave12345'])
             ->assertSessionHasErrors(['correo' => 'Tu cuenta está suspendida. Comunícate con el administrador.']);
    }

    public function test_paginas_del_cliente_y_la_entidad_cargan(): void
    {
        $entidad = $this->entidadVerificada($this->nit());
        $cliente = $this->cliente();

        $this->actingAs($cliente);
        foreach (['/cliente', '/cliente/perfil', '/cliente/entidades', "/cliente/entidades/{$entidad->entidad->id_entidad}",
                  '/cliente/solicitudes', '/cliente/solicitudes/create'] as $url) {
            $this->get($url)->assertOk();
        }
        $this->put('/cliente/perfil', ['nombre_razon_social' => 'Nuevo Nombre', 'telefono' => '+57 310 000 0000'])->assertSessionHas('ok');
        $this->assertSame('+573100000000', $cliente->cliente->fresh()->telefono);

        $this->actingAs($entidad);
        foreach (['/entidad', '/entidad/perfil', '/entidad/solicitudes', '/entidad/obras', '/entidad/trabajadores',
                  '/entidad/trabajadores/create', '/cuenta/password'] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
