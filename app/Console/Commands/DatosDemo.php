<?php

namespace App\Console\Commands;

use App\Models\Cliente;
use App\Models\Cronograma;
use App\Models\Entidad;
use App\Models\Evidencia;
use App\Models\Novedad;
use App\Models\Obra;
use App\Models\Rol;
use App\Models\Solicitud;
use App\Models\Trabajador;
use App\Models\Usuario;
use App\Models\AvanceObra;
use App\Models\ActividadTrabajador;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Llena la base con datos de demostración para probar o presentar el sistema:
 * 3 entidades, 3 trabajadores, 1 cliente, 3 solicitudes, cotizaciones y una obra
 * en ejecución con cronograma, avances con fotos y una extensión de plazo.
 *
 *     php artisan obracontrol:datos-demo
 *
 * Todas las cuentas usan la contraseña Demo12345. Se ejecuta UNA vez sobre una base
 * recién instalada (si los correos ya existen, se detiene sin cambiar nada).
 */
class DatosDemo extends Command
{
    protected $signature = 'obracontrol:datos-demo';
    protected $description = 'Crea datos de demostración (cuentas de prueba, una obra en ejecución, cotizaciones...)';

    private const CLAVE = 'Demo12345';

    public function handle(): int
    {
        if (Usuario::where('correo', 'camila@demo.co')->exists()) {
            $this->warn('Los datos de demostración ya existen. Para volver a crearlos, reinstale la base con 00_instalar.sql.');
            return self::SUCCESS;
        }

        $foto  = public_path('img/Structure-under-construction.png');
        $foto2 = public_path('img/Team on site.png');
        if (! is_file($foto) || ! is_file($foto2)) {
            $this->error('Faltan las imágenes en public/img (Structure-under-construction.png y Team on site.png).');
            return self::FAILURE;
        }

        // ---------- Cuentas ----------
        $this->usuario('admin@demo.co', Rol::SUPER_ADMIN);

        $andina  = $this->entidad('andina@demo.co', 'Andina Construcciones S.A.S.', '900123456-7', '+576017451820',
            'Remodelaciones de cocinas, baños y fachadas en Chapinero, Usaquén y Teusaquillo. 12 años de experiencia.', true);
        $habitat = $this->entidad('habitat@demo.co', 'Hábitat Obras S.A.S.', '901234567-1', '+576016123048',
            'Acabados, pintura y carpintería para vivienda y oficina en el norte de Bogotá.', true);
        $this->entidad('cubierta@demo.co', 'Cubierta Urbana S.A.S.', '902345678-4', '+576014329016',
            'Impermeabilización de cubiertas y terrazas. Garantía escrita de 5 años.', false);

        $laura  = $this->trabajador($andina, 'laura@demo.co', 'Laura Torres', true);
        $carlos = $this->trabajador($andina, 'carlos@demo.co', 'Carlos Rojas', false);
        $this->trabajador($andina, 'pedro@demo.co', 'Pedro Gómez', false);

        $camila = $this->usuario('camila@demo.co', Rol::CLIENTE);
        $cliente = Cliente::create([
            'id_usuario' => $camila->id_usuario, 'tipo_persona' => Cliente::NATURAL,
            'nombre_razon_social' => 'Camila Martínez', 'documento' => '1020304050', 'telefono' => '+573001234567',
        ]);

        // ---------- Solicitud 1: baño → obra en ejecución ----------
        $bano = Solicitud::create([
            'id_cliente' => $cliente->id_cliente, 'tipo_obra' => 'Remodelación de baño',
            'descripcion' => 'Cambiar enchape de piso y muros, sanitario y mueble de lavamanos. Baño de 2,5 x 1,8 m.',
            'presupuesto_estimado' => 18000000, 'direccion_obra' => 'Cra. 13 # 58-24, Chapinero',
        ]);
        $bano->enviarA([$andina->id_entidad]);
        $envio = $bano->envios()->first();
        $envio->aprobar();
        $cot = $envio->crearCotizacion(['plazo_estimado' => 30, 'tipo_plazo' => 'CALENDARIO'], [
            ['id_material' => $this->material('Cemento gris'), 'cantidad' => 12, 'valor_unitario' => 32000],
            ['id_material' => $this->material('Otro'), 'detalle' => 'Enchape porcelanato 60x60', 'cantidad' => 14, 'valor_unitario' => 95000],
            ['id_material' => $this->material('Mano de obra oficial'), 'cantidad' => 18, 'valor_unitario' => 180000],
            ['id_material' => $this->material('Mano de obra ayudante'), 'cantidad' => 18, 'valor_unitario' => 110000],
        ]);
        $cot->aceptar();

        $obra = Obra::create([
            'id_cotizacion' => $cot->id_cotizacion, 'id_lider' => $laura->id_trabajador,
            'fecha_inicio' => now()->subDays(10)->toDateString(), 'fecha_fin_estimada' => now()->addDays(20)->toDateString(),
        ]);

        $cron = Cronograma::create(['id_obra' => $obra->id_obra]);
        $actividades = [
            ['Retiro de enchape antiguo', 'Demolición de piso y muros, retiro de escombros.', -10, -7],
            ['Instalación de enchape', 'Piso y muros en porcelanato 60x60.', -6, 6],
            ['Aparatos sanitarios y mueble', 'Sanitario, lavamanos y mueble flotante.', 7, 14],
            ['Acabados y entrega', 'Boquilla, silicona, limpieza final y entrega.', 15, 19],
        ];
        $creadas = [];
        foreach ($actividades as [$nombre, $desc, $ini, $fin]) {
            $act = $cron->actividades()->create([
                'nombre' => $nombre, 'descripcion' => $desc,
                'fecha_inicio' => now()->addDays($ini)->toDateString(), 'fecha_fin' => now()->addDays($fin)->toDateString(),
            ]);
            $act->asignarTrabajador($carlos, ActividadTrabajador::RESPONSABLE);
            $act->asignarTrabajador($laura, ActividadTrabajador::APOYO);
            $creadas[] = $act;
        }
        $cron->publicar();

        $this->avance($creadas[0], 'Demolición completa', 'Se retiró todo el enchape y se sacaron 3 viajes de escombro.', $foto);
        $creadas[0]->refresh()->completar();
        $this->avance($creadas[1], 'Piso instalado', 'Piso terminado; mañana se empieza con los muros.', $foto2);
        DB::statement('CALL sp_actualizar_avance_obras()');
        DB::statement('CALL sp_publicar_avances()');
        $this->avance($creadas[1], 'Muro norte enchapado', 'Avance del día: muro norte completo.', $foto);   // aún sin publicar

        $extension = Novedad::registrar($obra, $laura->usuario, [
            'tipo_novedad' => 'CLIMA', 'descripcion' => 'Lluvia fuerte dos días seguidos: el mortero necesita más tiempo de secado.',
            'dias_solicitados' => 3,
        ], [$this->archivo($foto2)]);
        $extension->decidirEntidad(Novedad::DECISION_APROBADA, 'De acuerdo, son días de lluvia reportados.');

        Novedad::registrar($obra, $laura->usuario, [
            'tipo_novedad' => 'FALTA_MATERIAL', 'descripcion' => 'El proveedor retrasó 2 cajas de porcelanato.',
        ]);
        Novedad::registrar($obra, $camila, [
            'tipo_novedad' => 'OTRO', 'descripcion' => '¿Pueden trabajar el sábado en la mañana?',
        ]);

        // ---------- Solicitud 2: cocina → dos cotizaciones por revisar ----------
        $cocina = Solicitud::create([
            'id_cliente' => $cliente->id_cliente, 'tipo_obra' => 'Remodelación de cocina',
            'descripcion' => 'Mesón en cuarzo, gabinetes superiores e inferiores y enchape de salpicadero.',
            'presupuesto_estimado' => 30000000, 'direccion_obra' => 'Cl. 140 # 11-45, Usaquén',
        ]);
        $cocina->enviarA([$andina->id_entidad, $habitat->id_entidad]);
        foreach ($cocina->envios()->get() as $i => $e) {
            $e->aprobar();
            $e->crearCotizacion(['plazo_estimado' => 25 + $i * 5, 'tipo_plazo' => 'HABILES'], [
                ['id_material' => $this->material('Otro'), 'detalle' => 'Mesón en cuarzo blanco', 'cantidad' => 1, 'valor_unitario' => 9800000 + $i * 900000],
                ['id_material' => $this->material('Otro'), 'detalle' => 'Gabinetes en madera RH', 'cantidad' => 1, 'valor_unitario' => 12500000 + $i * 600000],
                ['id_material' => $this->material('Mano de obra oficial'), 'cantidad' => 20, 'valor_unitario' => 180000],
            ]);
        }

        // ---------- Solicitud 3: borrador ----------
        Solicitud::create([
            'id_cliente' => $cliente->id_cliente, 'tipo_obra' => 'Pintura de apartamento',
            'descripcion' => 'Pintura de muros y techos, 3 habitaciones, sala y comedor. 85 m².',
            'presupuesto_estimado' => 6500000, 'direccion_obra' => 'Cra. 19 # 39-20, Teusaquillo',
        ]);

        $this->info('Datos de demostración creados. Contraseña de todas las cuentas: ' . self::CLAVE);
        $this->table(['Rol', 'Correo'], [
            ['Super admin', 'admin@demo.co'],
            ['Cliente', 'camila@demo.co'],
            ['Entidad verificada', 'andina@demo.co'],
            ['Entidad verificada', 'habitat@demo.co'],
            ['Entidad en revisión', 'cubierta@demo.co'],
            ['Trabajador (líder de la obra)', 'laura@demo.co'],
            ['Trabajador (apoyo)', 'carlos@demo.co'],
        ]);

        return self::SUCCESS;
    }

    // ---------- Apoyo ----------

    private function usuario(string $correo, string $rol): Usuario
    {
        return Usuario::create([
            'correo' => $correo, 'password_hash' => self::CLAVE, 'id_rol' => Rol::idDe($rol),
            'acepta_tratamiento_datos' => true, 'fecha_aceptacion_datos' => now(), 'version_politica' => config('obracontrol.version_politica'),
        ]);
    }

    private function entidad(string $correo, string $razon, string $nit, string $tel, string $desc, bool $verificada): Entidad
    {
        $entidad = Entidad::create([
            'id_usuario_admin' => $this->usuario($correo, Rol::ADMIN_ENTIDAD)->id_usuario,
            'razon_social' => $razon, 'nit' => $nit, 'telefono_contacto' => $tel, 'descripcion' => $desc,
            'certificado_url' => 'certificados/demo.pdf',
        ]);
        $entidad->enviarAVerificacion();
        if ($verificada) {
            $entidad->verificar();
        }

        return $entidad;
    }

    private function trabajador(Entidad $entidad, string $correo, string $nombre, bool $lider): Trabajador
    {
        $usuario = $this->usuario($correo, Rol::TRABAJADOR);
        $foto = $this->archivo(public_path('img/Team on site.png'))->store('trabajadores', config('filesystems.archivos', 'public'));

        return Trabajador::create([
            'id_usuario' => $usuario->id_usuario, 'id_entidad' => $entidad->id_entidad,
            'nombre' => $nombre, 'foto_url' => $foto, 'es_lider' => $lider,
        ]);
    }

    private function material(string $nombre): int
    {
        return \App\Models\Material::where('nombre', $nombre)->value('id_material');
    }

    private function avance($actividad, string $titulo, string $descripcion, string $foto): void
    {
        AvanceObra::registrarConEvidencias($actividad->refresh(), ['titulo' => $titulo, 'descripcion' => $descripcion], [$this->archivo($foto)]);
    }

    /** Un archivo del disco presentado como si viniera de un formulario. */
    private function archivo(string $ruta): UploadedFile
    {
        $copia = tempnam(sys_get_temp_dir(), 'oc') . '.png';
        copy($ruta, $copia);

        return new UploadedFile($copia, basename($ruta), 'image/png', null, true);
    }
}
