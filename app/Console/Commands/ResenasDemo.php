<?php

namespace App\Console\Commands;

use App\Models\Cliente;
use App\Models\Entidad;
use App\Models\Material;
use App\Models\Obra;
use App\Models\Resena;
use App\Models\Rol;
use App\Models\Solicitud;
use App\Models\Trabajador;
use App\Models\Usuario;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

/**
 * Da reseñas de ejemplo a cada empresa verificada, para presentar el sistema.
 *
 *     php artisan obracontrol:resenas-demo
 *
 * Por empresa crea 3 obras ya terminadas y CERRADAS, siguiendo el camino real
 * (solicitud → aprobación → cotización con ítems → aceptación → obra → cierre),
 * y el cliente califica cada una. Así pasa por todos los triggers y el promedio
 * de la empresa lo recalcula la base de datos.
 * Si la empresa no tiene líder de obra, le crea uno (contraseña Demo12345).
 * Se salta las empresas que ya tienen 3 reseñas o más: se puede ejecutar varias veces.
 */
class ResenasDemo extends Command
{
    protected $signature = 'obracontrol:resenas-demo';
    protected $description = 'Crea obras cerradas con reseñas de ejemplo para cada empresa verificada';

    private const CLAVE = 'Demo12345';

    /** Por empresa: [tipo de obra, dirección, presupuesto, estrellas, comentario] */
    private const OBRAS = [
        'Andina Construcciones S.A.S.' => [
            ['Remodelación de cocina', 'Cl. 72 # 9-40, Chapinero', 26000000, 5, 'Excelente trabajo. Cumplieron el plazo y dejaron todo limpio.'],
            ['Arreglo de fachada', 'Cra. 7 # 116-20, Usaquén', 14000000, 4, 'Buen acabado. Se demoraron dos días más por la lluvia, pero avisaron a tiempo.'],
            ['Remodelación de baño social', 'Cl. 45 # 20-31, Teusaquillo', 11000000, 5, 'Muy profesionales, el líder siempre respondió mis preguntas.'],
        ],
        'Hábitat Obras S.A.S.' => [
            ['Pintura de apartamento', 'Cra. 15 # 127-10, Usaquén', 6800000, 5, 'Pintaron en tres días y protegieron muy bien los muebles.'],
            ['Carpintería de clósets', 'Cl. 134 # 19-52, Usaquén', 9500000, 4, 'Los clósets quedaron muy bonitos. Faltó ajustar una puerta al final.'],
            ['Acabados de oficina', 'Av. 19 # 104-37, Santa Bárbara', 18500000, 4, 'Buen equipo y buena comunicación durante toda la obra.'],
        ],
        'Constructora La Sabana S.A.S.' => [
            ['Ampliación de segundo piso', 'Cl. 152 # 54-18, Suba', 85000000, 5, 'Obra grande y la entregaron en la fecha prometida. Muy recomendados.'],
            ['Construcción de muro de cerramiento', 'Cra. 58 # 128-40, Suba', 12000000, 4, 'Trabajo sólido. El presupuesto se respetó.'],
            ['Placa de garaje', 'Cl. 170 # 45-12, Toberín', 16000000, 3, 'El resultado es bueno, pero hubo retrasos al comienzo.'],
        ],
        'Eléctricos R&V S.A.S.' => [
            ['Cambio de red eléctrica', 'Cra. 24 # 63-15, Galerías', 9800000, 5, 'Revisaron todo con cuidado y entregaron certificado RETIE.'],
            ['Instalación de iluminación LED', 'Cl. 93 # 14-20, Chicó', 4200000, 5, 'Rápidos y ordenados. La casa quedó mucho mejor iluminada.'],
            ['Tablero eléctrico nuevo', 'Cra. 50 # 24-61, Salitre', 3500000, 4, 'Buen servicio, llegaron puntuales.'],
        ],
        'Plomería Express S.A.S.' => [
            ['Reparación de tubería', 'Cl. 26 Sur # 30-12, Restrepo', 2800000, 4, 'Encontraron la fuga rápido y repararon sin romper de más.'],
            ['Cambio de calentador', 'Cra. 68 # 1-45, Marsella', 3900000, 5, 'Excelente atención, explicaron cómo usar el calentador nuevo.'],
            ['Red hidráulica de cocina', 'Cl. 40 Sur # 72-08, Kennedy', 5200000, 4, 'Cumplidos y con buen precio.'],
        ],
        'Drywall Pro Colombia S.A.S.' => [
            ['División en drywall', 'Cra. 11 # 82-71, El Retiro', 7400000, 5, 'Hicieron la división de la oficina en un fin de semana. Impecable.'],
            ['Cielo raso en drywall', 'Cl. 63 # 68-35, Normandía', 6100000, 4, 'Quedó muy bien; recomiendo pedir la pintura incluida.'],
            ['Mueble de TV en drywall', 'Cra. 30 # 85-14, Polo Club', 3300000, 5, 'Diseño moderno y muy bien terminado.'],
        ],
        'Pisos y Acabados del Norte S.A.S.' => [
            ['Instalación de piso laminado', 'Cl. 147 # 12-90, Cedritos', 8900000, 5, 'El piso quedó perfecto y sin desniveles.'],
            ['Enchape de terraza', 'Cra. 9 # 153-22, Cedritos', 7600000, 4, 'Buen trabajo, aunque dejaron algo de material al terminar.'],
            ['Pulido de piso en madera', 'Cl. 106 # 18-40, Santa Paula', 4100000, 5, 'El piso parece nuevo. Muy buen trato.'],
        ],
    ];

    public function handle(): int
    {
        $clientes = Cliente::whereIn('nombre_razon_social', ['Camila Martínez', 'Julián Herrera', 'Mariana López', 'Andrés Castro'])
            ->orderBy('id_cliente')->get();
        if ($clientes->isEmpty()) {
            $this->error('No hay clientes de demostración para dejar las reseñas.');
            return self::FAILURE;
        }

        $resumen = [];
        $n = 0;
        foreach (Entidad::where('estado_verificacion', 'VERIFICADA')->orderBy('id_entidad')->get() as $entidad) {
            $obras = self::OBRAS[$entidad->razon_social] ?? $this->obrasGenericas();
            $ya = $this->contarResenas($entidad);
            if ($ya >= 3) {
                $resumen[] = [$entidad->razon_social, "ya tenía {$ya}", $entidad->calificacion_promedio];
                continue;
            }

            // Sin transacción externa: sp_aceptar_cotizacion abre y confirma la suya propia.
            $lider = $this->lider($entidad);
            foreach (array_slice($obras, $ya) as $i => [$tipo, $direccion, $presupuesto, $estrellas, $comentario]) {
                $this->obraCalificada($entidad, $lider, $clientes[$n++ % $clientes->count()],
                    $tipo, $direccion, $presupuesto, $estrellas, $comentario, 150 - ($i + $ya) * 40);
            }

            $resumen[] = [$entidad->razon_social, (count($obras) - $ya) . ' nuevas', $entidad->refresh()->calificacion_promedio];
        }

        $this->info('Reseñas de ejemplo listas.');
        $this->table(['Empresa', 'Reseñas', 'Promedio'], $resumen);

        return self::SUCCESS;
    }

    private function obraCalificada(Entidad $entidad, Trabajador $lider, Cliente $cliente, string $tipo, string $direccion,
                                    int $presupuesto, int $estrellas, string $comentario, int $haceDias): void
    {
        $solicitud = Solicitud::create([
            'id_cliente' => $cliente->id_cliente, 'tipo_obra' => $tipo,
            'descripcion' => "{$tipo}. Trabajo completo con materiales y mano de obra.",
            'presupuesto_estimado' => $presupuesto, 'direccion_obra' => $direccion,
        ]);
        $solicitud->enviarA([$entidad->id_entidad]);
        $envio = $solicitud->envios()->first();
        $envio->aprobar();

        $materiales = round($presupuesto * 0.55, -3);
        $cotizacion = $envio->crearCotizacion(['plazo_estimado' => 20, 'tipo_plazo' => 'CALENDARIO'], [
            ['id_material' => $this->material('Otro'), 'detalle' => "Materiales: {$tipo}", 'cantidad' => 1, 'valor_unitario' => $materiales],
            ['id_material' => $this->material('Mano de obra oficial'), 'cantidad' => 10, 'valor_unitario' => round(($presupuesto - $materiales) * 0.9 / 10, -3)],
        ]);
        $cotizacion->aceptar();

        $inicio = now()->subDays($haceDias);
        $obra = Obra::create([
            'id_cotizacion' => $cotizacion->id_cotizacion, 'id_lider' => $lider->id_trabajador,
            'fecha_inicio' => $inicio->toDateString(), 'fecha_fin_estimada' => $inicio->copy()->addDays(20)->toDateString(),
        ]);
        $obra->porcentaje_avance = 100;
        $obra->finalizar();
        $obra->aprobarPorEntidad();
        $obra->aprobarPorCliente();
        $obra->cerrar();

        $resena = Resena::create([
            'id_obra' => $obra->id_obra, 'calificacion_estrellas' => $estrellas, 'comentario' => $comentario,
        ]);

        // Fechas en el pasado para que el historial se vea real
        DB::table('t_solicitud')->where('id_solicitud', $solicitud->id_solicitud)->update(['fecha_creacion' => $inicio->copy()->subDays(10)]);
        DB::table('t_resena')->where('id_resena', $resena->id_resena)->update(['fecha' => $inicio->copy()->addDays(22)->setTime(10, 30)]);
    }

    private function lider(Entidad $entidad): Trabajador
    {
        $lider = Trabajador::where('id_entidad', $entidad->id_entidad)->lideresElegibles()->first();
        if ($lider) {
            return $lider;
        }

        $slug = strtolower(preg_replace('/[^a-z]/i', '', iconv('UTF-8', 'ASCII//TRANSLIT', explode(' ', $entidad->razon_social)[0])));
        $usuario = Usuario::create([
            'correo' => "lider.{$slug}{$entidad->id_entidad}@demo.co", 'password_hash' => self::CLAVE,
            'id_rol' => Rol::idDe(Rol::TRABAJADOR),
            'acepta_tratamiento_datos' => true, 'fecha_aceptacion_datos' => now(),
            'version_politica' => config('obracontrol.version_politica'),
        ]);
        $copia = tempnam(sys_get_temp_dir(), 'oc') . '.png';
        copy(public_path('img/Team on site.png'), $copia);
        $foto = (new UploadedFile($copia, 'lider.png', 'image/png', null, true))
            ->store('trabajadores', config('filesystems.archivos', 'public'));

        return Trabajador::create([
            'id_usuario' => $usuario->id_usuario, 'id_entidad' => $entidad->id_entidad,
            'nombre' => 'Líder de obra ' . explode(' ', $entidad->razon_social)[0], 'foto_url' => $foto, 'es_lider' => true,
        ]);
    }

    private function contarResenas(Entidad $entidad): int
    {
        return DB::table('t_resena as r')
            ->join('v_resumen_obra as o', 'o.id_obra', '=', 'r.id_obra')
            ->where('o.id_entidad', $entidad->id_entidad)->count();
    }

    private function obrasGenericas(): array
    {
        return [
            ['Remodelación general', 'Cra. 20 # 50-10, Bogotá', 12000000, 5, 'Muy buen trabajo, lo recomiendo.'],
            ['Mantenimiento de vivienda', 'Cl. 80 # 30-25, Bogotá', 5000000, 4, 'Cumplieron con lo acordado.'],
            ['Arreglos locativos', 'Cra. 45 # 100-15, Bogotá', 3000000, 4, 'Rápidos y amables.'],
        ];
    }

    private function material(string $nombre): int
    {
        return Material::where('nombre', $nombre)->value('id_material');
    }
}
