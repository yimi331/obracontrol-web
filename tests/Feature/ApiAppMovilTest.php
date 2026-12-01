<?php

namespace Tests\Feature;

use App\Models\Actividad;
use App\Models\Cronograma;
use App\Models\Entidad;
use App\Models\Novedad;
use App\Models\Obra;
use App\Models\Rol;
use App\Models\Solicitud;
use App\Models\Trabajador;
use App\Models\Usuario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/**
 * Prueba la API de la app móvil (/api/v1) contra la base real, con sus
 * triggers y procedimientos. Comprueba también que la web y la app
 * comparten los datos: lo que hace la entidad (modelos de la web) aparece
 * en la app y lo que sube la app queda en las mismas tablas.
 */
class ApiAppMovilTest extends TestCase
{
    private string $s;
    private int $n = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->s = strtolower(Str::random(6));
    }

    // ---------------- Ayudas ----------------

    /** Petición de la app con su token (Authorization: Bearer ...). */
    private function app(string $token): static
    {
        // Laravel recuerda el usuario de la petición anterior: se olvida para
        // que cada token se evalúe solo
        $this->app['auth']->forgetGuards();

        return $this->withToken($token)->withHeader('Accept', 'application/json');
    }

    private function login(string $correo, string $password = 'Clave12345'): string
    {
        $this->app['auth']->forgetGuards();
        $r = $this->withoutToken()->postJson('/api/v1/auth/login', ['correo' => $correo, 'password' => $password]);
        $r->assertOk()->assertJsonStructure(['token', 'usuario' => ['id_usuario', 'rol', 'nombre']]);

        return $r->json('token');
    }

    private function nit(): string
    {
        return '9' . random_int(10000000, 99999999) . '-' . random_int(0, 9);
    }

    private function entidadVerificada(): Entidad
    {
        $u = Usuario::create([
            'correo' => 'e' . (++$this->n) . "@{$this->s}.com", 'password_hash' => 'Clave12345', 'id_rol' => Rol::idDe(Rol::ADMIN_ENTIDAD),
            'acepta_tratamiento_datos' => true, 'fecha_aceptacion_datos' => now(), 'version_politica' => '1.0',
        ]);
        $e = Entidad::create(['id_usuario_admin' => $u->id_usuario, 'razon_social' => "Constructora {$this->s}", 'nit' => $this->nit(),
                              'certificado_url' => 'c.pdf', 'descripcion' => 'Remodelaciones', 'telefono_contacto' => '6012345678']);
        $e->enviarAVerificacion();
        $e->verificar();

        return $e->fresh();
    }

    /** Trabajador creado por la entidad en la WEB: con contraseña generada y sin aceptar la política. */
    private function trabajador(Entidad $e, bool $lider): array
    {
        $r = Trabajador::crearConCuenta($e, [
            'correo' => 't' . (++$this->n) . "@{$this->s}.com", 'nombre' => "Trabajador {$this->n}", 'foto_url' => 'f.jpg', 'es_lider' => $lider,
        ]);

        return [$r['trabajador'], $r['password']];
    }

    private function mensajeError(TestResponse $r): string
    {
        return (string) ($r->json('error') ?? $r->json('message'));
    }

    // ---------------- La prueba ----------------

    public function test_flujo_completo_desde_la_app(): void
    {
        $entidad = $this->entidadVerificada();
        [$lider, $passLider] = $this->trabajador($entidad, true);
        [$apoyo, $passApoyo] = $this->trabajador($entidad, false);

        // ---------- 1. Registro del cliente desde la app ----------
        $correoCliente = "cliente@{$this->s}.com";
        $r = $this->postJson('/api/v1/auth/registro-cliente', [
            'tipo_persona' => 'NATURAL', 'nombre_razon_social' => 'Camila Torres', 'documento' => (string) random_int(10000000, 9999999999),
            'telefono' => '300 123 4567', 'correo' => strtoupper($correoCliente), 'password' => 'Clave12345', 'acepta_politica' => true,
        ]);
        $r->assertCreated()->assertJsonPath('usuario.rol', 'CLIENTE')->assertJsonPath('usuario.politica_vigente', true);
        $this->postJson('/api/v1/auth/registro-cliente', ['correo' => $correoCliente])->assertStatus(422);

        // La misma cuenta entra a la WEB
        $this->app['auth']->forgetGuards();
        $this->withoutToken()->post('/login', ['correo' => $correoCliente, 'password' => 'Clave12345'])->assertRedirect('/cliente');
        $this->post('/logout');

        $tCliente = $this->login($correoCliente);
        $this->withoutToken()->postJson('/api/v1/auth/login', ['correo' => $correoCliente, 'password' => 'mala'])
             ->assertStatus(422)->assertJsonValidationErrors('correo');
        $this->app($tCliente)->getJson('/api/v1/me')->assertOk()->assertJsonPath('cliente.nombre_razon_social', 'Camila Torres');

        // ---------- 2. Entidades y solicitud con adjunto ----------
        $this->app($tCliente)->getJson('/api/v1/entidades?buscar=' . $this->s)->assertOk()
             ->assertJsonFragment(['id_entidad' => $entidad->id_entidad, 'obras_realizadas' => 0]);

        $r = $this->app($tCliente)->post('/api/v1/solicitudes', [
            'tipo_obra' => 'Remodelación de baño', 'descripcion' => 'Cambiar enchape y sanitario',
            'presupuesto_estimado' => 8000000, 'direccion_obra' => 'Cra 10 # 20-30, Bogotá',
            'archivos' => [UploadedFile::fake()->image('bano.jpg', 800, 600)],
        ]);
        $r->assertCreated()->assertJsonPath('estado', 'BORRADOR')->assertJsonCount(1, 'adjuntos')->assertJsonPath('adjuntos.0.tipo', 'FOTO');
        $idSolicitud = $r->json('id_solicitud');

        $this->app($tCliente)->postJson("/api/v1/solicitudes/{$idSolicitud}/enviar", ['entidades' => [$entidad->id_entidad]])
             ->assertOk()->assertJsonPath('estado', 'ABIERTA')->assertJsonPath('envios.0.estado', 'PENDIENTE');

        // ---------- 3. La entidad (en la WEB) aprueba y cotiza; el cliente responde en la app ----------
        $envio = Solicitud::find($idSolicitud)->envios()->first();
        $envio->aprobar();
        $cot1 = $envio->crearCotizacion(['plazo_estimado' => 30, 'tipo_plazo' => 'CALENDARIO'],
                                        [['id_material' => 2, 'cantidad' => 10, 'valor_unitario' => 32000]]);

        $notis = $this->app($tCliente)->getJson('/api/v1/notificaciones')->assertOk()->json();
        $this->assertContains('COTIZACION', array_column($notis, 'tipo'));

        $this->app($tCliente)->getJson("/api/v1/cotizaciones/{$cot1->id_cotizacion}")->assertOk()
             ->assertJsonPath('monto_total', 320000)->assertJsonPath('puede_responder', true)->assertJsonPath('items.0.material', 'Cemento gris');
        $this->app($tCliente)->postJson("/api/v1/cotizaciones/{$cot1->id_cotizacion}/rechazar", ['motivo' => 'Muy costosa'])
             ->assertOk()->assertJsonPath('estado', 'RECHAZADA');

        $cot2 = $envio->fresh()->crearCotizacion(['plazo_estimado' => 28, 'tipo_plazo' => 'CALENDARIO'],
                                                 [['id_material' => 2, 'cantidad' => 10, 'valor_unitario' => 30000]]);
        $this->app($tCliente)->postJson("/api/v1/cotizaciones/{$cot2->id_cotizacion}/aceptar")->assertOk();
        $this->assertSame('ACEPTADA', $cot2->fresh()->estado);
        $this->app($tCliente)->postJson("/api/v1/cotizaciones/{$cot2->id_cotizacion}/aceptar")->assertForbidden();

        // ---------- 4. La entidad (WEB) crea la obra y publica el cronograma ----------
        $obra = Obra::create(['id_cotizacion' => $cot2->id_cotizacion, 'id_lider' => $lider->id_trabajador,
                              'fecha_inicio' => now()->toDateString(), 'fecha_fin_estimada' => now()->addDays(30)->toDateString()]);
        $cron = Cronograma::create(['id_obra' => $obra->id_obra]);
        $a1 = Actividad::create(['id_cronograma' => $cron->id_cronograma, 'nombre' => 'Demolición',
                                 'fecha_inicio' => now()->toDateString(), 'fecha_fin' => now()->addDays(5)->toDateString()]);
        $a2 = Actividad::create(['id_cronograma' => $cron->id_cronograma, 'nombre' => 'Enchape',
                                 'fecha_inicio' => now()->addDays(6)->toDateString(), 'fecha_fin' => now()->addDays(10)->toDateString()]);
        $a1->asignarTrabajador($lider, 'RESPONSABLE');
        $a1->asignarTrabajador($apoyo, 'APOYO');
        $a2->asignarTrabajador($apoyo, 'RESPONSABLE');
        $cron->publicar();

        // ---------- 5. El líder entra con la contraseña generada ----------
        $tLider = $this->login($lider->usuario->correo, $passLider);
        $this->app($tLider)->getJson('/api/v1/obras')->assertForbidden()->assertJsonPath('codigo', 'CAMBIAR_PASSWORD');
        $this->app($tLider)->putJson('/api/v1/cuenta/password', [
            'password_actual' => 'equivocada', 'password' => 'Nueva12345', 'password_confirmation' => 'Nueva12345',
        ])->assertStatus(422)->assertJsonValidationErrors('password_actual');
        $this->app($tLider)->putJson('/api/v1/cuenta/password', [
            'password_actual' => $passLider, 'password' => 'Nueva12345', 'password_confirmation' => 'Nueva12345',
        ])->assertOk();
        $this->app($tLider)->getJson('/api/v1/obras')->assertForbidden()->assertJsonPath('codigo', 'ACEPTAR_POLITICA');
        $this->app($tLider)->postJson('/api/v1/cuenta/politica', ['acepta_politica' => true])->assertOk();

        $this->app($tLider)->getJson('/api/v1/obras')->assertOk()
             ->assertJsonPath('0.id_obra', $obra->id_obra)->assertJsonPath('0.soy_lider', true)->assertJsonPath('0.monto_total', null);
        $this->app($tLider)->getJson("/api/v1/obras/{$obra->id_obra}")->assertOk()
             ->assertJsonPath('permisos.registrar_avance', true)->assertJsonPath('permisos.finalizar', true)
             ->assertJsonCount(2, 'cronograma.actividades')->assertJsonPath('cronograma.actividades.0.trabajadores.0.rol_en_actividad', 'RESPONSABLE');

        // ---------- 6. Avances con evidencia ----------
        $this->app($tLider)->post("/api/v1/actividades/{$a1->id_actividad}/avances", ['titulo' => 'Sin foto'])
             ->assertStatus(422)->assertJsonValidationErrors('archivos');
        $this->app($tLider)->postJson("/api/v1/actividades/{$a2->id_actividad}/completar")
             ->assertStatus(422)->assertJsonPath('error', 'La actividad no puede completarse sin al menos un avance con evidencia');

        $this->app($tLider)->post("/api/v1/actividades/{$a1->id_actividad}/avances", [
            'titulo' => 'Retiro de enchape', 'descripcion' => 'Se retiró el enchape viejo',
            'archivos' => [UploadedFile::fake()->image('avance.jpg', 1200, 900)],
        ])->assertCreated()->assertJsonPath('avance.numero_avance', 1)->assertJsonPath('avance.evidencias.0.tipo', 'FOTO');
        $this->assertSame('EN_CURSO', $a1->fresh()->estado);
        $this->app($tLider)->postJson("/api/v1/actividades/{$a1->id_actividad}/completar")->assertOk();

        // El cliente no ve el avance hasta el proceso nocturno
        $this->app($tCliente)->getJson("/api/v1/obras/{$obra->id_obra}")->assertOk()
             ->assertJsonCount(0, 'cronograma.actividades.0.avances')->assertJsonPath('obra.monto_total', 300000);
        DB::statement('CALL sp_actualizar_avance_obras()');
        DB::statement('CALL sp_publicar_avances()');
        $r = $this->app($tCliente)->getJson("/api/v1/obras/{$obra->id_obra}")->assertOk()
             ->assertJsonCount(1, 'cronograma.actividades.0.avances');
        $this->assertGreaterThan(0, $r->json('obra.porcentaje_avance'));
        $this->assertNotNull($r->json('cronograma.actividades.0.avances.0.evidencias.0.url'));

        // ---------- 7. Novedades y extensión de plazo ----------
        $this->app($tLider)->post("/api/v1/obras/{$obra->id_obra}/novedades", [
            'tipo_novedad' => 'CLIMA', 'descripcion' => 'Lluvias toda la semana', 'dias_solicitados' => 3,
        ])->assertStatus(422)->assertJsonValidationErrors('archivos');   // CLIMA exige adjunto

        $r = $this->app($tLider)->post("/api/v1/obras/{$obra->id_obra}/novedades", [
            'tipo_novedad' => 'CLIMA', 'descripcion' => 'Lluvias toda la semana', 'dias_solicitados' => 3,
            'archivos' => [UploadedFile::fake()->image('lluvia.jpg')],
        ])->assertCreated()->assertJsonPath('decision_entidad', 'PENDIENTE')->assertJsonPath('autor.rol', 'LIDER');
        $novedad = Novedad::find($r->json('id_novedad'));

        $this->app($tCliente)->post("/api/v1/obras/{$obra->id_obra}/novedades", ['tipo_novedad' => 'CLIMA', 'descripcion' => 'Llueve'])
             ->assertStatus(422);   // el trigger: ese tipo no lo registra el cliente

        $fin = $obra->fresh()->fecha_fin_estimada;
        $this->app($tCliente)->postJson("/api/v1/novedades/{$novedad->id_novedad}/decision-cliente", ['decision' => 'APROBADA', 'observacion' => 'Ok'])
             ->assertForbidden();   // primero decide la entidad
        $novedad->decidirEntidad('APROBADA', 'Justificado');   // la entidad en la web
        $this->assertContains('EXTENSION', array_column($this->app($tCliente)->getJson('/api/v1/notificaciones')->json(), 'tipo'));
        $this->app($tCliente)->getJson("/api/v1/obras/{$obra->id_obra}")->assertJsonPath('novedades.0.puede_decidir_cliente', true);
        $this->app($tCliente)->postJson("/api/v1/novedades/{$novedad->id_novedad}/decision-cliente", ['decision' => 'APROBADA', 'observacion' => 'De acuerdo'])
             ->assertOk()->assertJsonPath('estado', 'APROBADA');
        $this->assertSame($fin->copy()->addDays(3)->toDateString(), $obra->fresh()->fecha_fin_estimada->toDateString());

        // ---------- 8. El trabajador de apoyo solo consulta ----------
        $tApoyo = $this->login($apoyo->usuario->correo, $passApoyo);
        $this->app($tApoyo)->putJson('/api/v1/cuenta/password', [
            'password_actual' => $passApoyo, 'password' => 'Apoyo12345', 'password_confirmation' => 'Apoyo12345'])->assertOk();
        $this->app($tApoyo)->postJson('/api/v1/cuenta/politica', ['acepta_politica' => true])->assertOk();
        $this->app($tApoyo)->getJson('/api/v1/trabajador/actividades')->assertOk()->assertJsonCount(2);
        $this->app($tApoyo)->getJson("/api/v1/obras/{$obra->id_obra}")->assertOk()
             ->assertJsonPath('permisos.registrar_avance', false)->assertJsonPath('obra.soy_lider', false);
        $this->app($tApoyo)->post("/api/v1/actividades/{$a2->id_actividad}/avances", [
            'titulo' => 'x', 'archivos' => [UploadedFile::fake()->image('x.jpg')]])->assertForbidden();
        $this->app($tApoyo)->getJson('/api/v1/solicitudes')->assertForbidden();   // es ruta de cliente

        // ---------- 9. Cierre: líder → entidad (web) → cliente → entidad (web) → calificación ----------
        $this->app($tLider)->postJson("/api/v1/obras/{$obra->id_obra}/finalizar")->assertOk();
        $obra->fresh()->aprobarPorEntidad();
        $this->app($tCliente)->getJson("/api/v1/obras/{$obra->id_obra}")->assertJsonPath('permisos.aprobar_cliente', true);
        $this->app($tCliente)->postJson("/api/v1/obras/{$obra->id_obra}/aprobar-cliente")->assertOk();
        $obra->fresh()->cerrar();
        $this->app($tCliente)->postJson("/api/v1/obras/{$obra->id_obra}/resena", ['calificacion_estrellas' => 5, 'comentario' => 'Excelente'])
             ->assertCreated();
        $this->app($tCliente)->postJson("/api/v1/obras/{$obra->id_obra}/resena", ['calificacion_estrellas' => 1])->assertForbidden();
        $this->assertSame('5.0', (string) $entidad->fresh()->calificacion_promedio);
        $this->app($tCliente)->getJson("/api/v1/entidades/{$entidad->id_entidad}")->assertOk()
             ->assertJsonPath('obras_realizadas', 1)->assertJsonPath('resenas.0.calificacion_estrellas', 5);

        // ---------- 10. Cerrar sesión revoca el token ----------
        $this->app($tCliente)->postJson('/api/v1/auth/logout')->assertOk();
        $this->app($tCliente)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_nadie_ve_lo_ajeno_desde_la_app(): void
    {
        $entidad = $this->entidadVerificada();
        [$lider] = $this->trabajador($entidad, true);

        $registro = fn (string $nombre) => $this->postJson('/api/v1/auth/registro-cliente', [
            'tipo_persona' => 'NATURAL', 'nombre_razon_social' => $nombre, 'documento' => (string) random_int(10000000, 9999999999),
            'telefono' => '3001234567', 'correo' => strtolower($nombre) . "@{$this->s}.com", 'password' => 'Clave12345', 'acepta_politica' => true,
        ])->assertCreated()->json('token');
        $tA = $registro('Ana');
        $tB = $registro('Beto');

        $idSol = $this->app($tA)->postJson('/api/v1/solicitudes', [
            'tipo_obra' => 'Pintura', 'descripcion' => 'Pintar la sala', 'presupuesto_estimado' => 900000, 'direccion_obra' => 'Calle 1',
        ])->assertCreated()->json('id_solicitud');

        $this->app($tB)->getJson("/api/v1/solicitudes/{$idSol}")->assertForbidden();
        $this->app($tB)->postJson("/api/v1/solicitudes/{$idSol}/enviar", ['entidades' => [$entidad->id_entidad]])->assertForbidden();
        $this->app($tB)->getJson('/api/v1/solicitudes')->assertOk()->assertJsonCount(0);

        // Una cuenta de entidad no usa la app
        $tEntidad = $this->login($entidad->administrador->correo);
        $this->app($tEntidad)->getJson('/api/v1/obras')->assertForbidden();

        // Sin token no hay acceso
        $this->app['auth']->forgetGuards();
        $this->withoutToken()->getJson('/api/v1/obras')->assertUnauthorized();
    }
}
