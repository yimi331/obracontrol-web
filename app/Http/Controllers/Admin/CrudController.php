<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * CRUD genérico para los catálogos del super admin.
 *
 * Un catálogo nuevo se crea con una clase pequeña que hereda de esta y dice:
 *   - qué modelo usa                       → modelo()
 *   - qué campos tiene el formulario       → campos()
 *   - cómo se validan                      → reglas()
 *   - título y nombre de ruta              → $titulo, $ruta
 * Las vistas también son genéricas: admin/catalogos/index y admin/catalogos/form.
 *
 * Ejemplo: MaterialController. Ruta:
 *   Route::resource('materiales', MaterialController::class)->except('show')->parameters(['materiales' => 'id']);
 */
abstract class CrudController extends Controller
{
    /** Título que se muestra en las vistas, ej. "Materiales". */
    protected string $titulo;

    /** Prefijo del nombre de las rutas, ej. "admin.materiales". */
    protected string $ruta;

    /** Acciones permitidas. Un catálogo que no se puede crear ni borrar deja solo 'edit'. */
    protected array $acciones = ['create', 'edit', 'delete'];

    /** Clase del modelo, ej. Material::class */
    abstract protected function modelo(): string;

    /**
     * Campos del formulario, en orden:
     *   'nombre' => ['etiqueta' => 'Nombre', 'tipo' => 'text']
     * Tipos: text, number, select (con 'opciones' => [valor => texto]), checkbox.
     * 'solo_crear' => true: el campo no se puede cambiar después (ej. un código que es la llave).
     */
    abstract protected function campos(): array;

    /** Reglas de validación. $registro es null al crear y el registro al editar. */
    abstract protected function reglas(?Model $registro): array;

    /** Orden del listado. */
    protected function ordenar($consulta)
    {
        return $consulta;
    }

    public function index(): View
    {
        $modelo = $this->modelo();

        return view('admin.catalogos.index', [
            'titulo'    => $this->titulo,
            'ruta'      => $this->ruta,
            'acciones'  => $this->acciones,
            'campos'    => $this->campos(),
            'registros' => $this->ordenar($modelo::query())->get(),
        ]);
    }

    public function create(): View
    {
        abort_unless(in_array('create', $this->acciones, true), 404);

        return $this->formulario(new ($this->modelo())());
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless(in_array('create', $this->acciones, true), 404);

        $modelo = $this->modelo();
        $modelo::create($this->datos($request, null));

        return redirect()->route("{$this->ruta}.index")->with('ok', 'Registro creado.');
    }

    public function edit(string $id): View
    {
        return $this->formulario($this->buscar($id));
    }

    public function update(Request $request, string $id): RedirectResponse
    {
        $registro = $this->buscar($id);
        $registro->update($this->datos($request, $registro));

        return redirect()->route("{$this->ruta}.index")->with('ok', 'Registro actualizado.');
    }

    /**
     * Borra el registro. Si otros registros lo usan (por ejemplo un material que ya
     * está en cotizaciones), la base de datos no lo deja y el usuario ve el mensaje.
     * En ese caso lo correcto es desactivarlo.
     */
    public function destroy(string $id): RedirectResponse
    {
        abort_unless(in_array('delete', $this->acciones, true), 404);

        $this->buscar($id)->delete();

        return redirect()->route("{$this->ruta}.index")->with('ok', 'Registro eliminado.');
    }

    // ---------- Apoyo ----------

    protected function buscar(string $id): Model
    {
        return ($this->modelo())::findOrFail($id);
    }

    protected function formulario(Model $registro): View
    {
        return view('admin.catalogos.form', [
            'titulo'   => $this->titulo,
            'ruta'     => $this->ruta,
            'campos'   => $this->campos(),
            'registro' => $registro,
        ]);
    }

    /** Valida y arma los datos a guardar. Los checkbox sin marcar llegan como false. */
    protected function datos(Request $request, ?Model $registro): array
    {
        $campos = $this->campos();

        foreach ($campos as $nombre => $campo) {
            if (($campo['tipo'] ?? 'text') === 'checkbox') {
                $request->merge([$nombre => $request->boolean($nombre)]);
            }
        }

        $datos = $request->validate($this->reglas($registro));

        // Al editar no se cambian los campos que solo se escriben al crear
        if ($registro?->exists) {
            foreach ($campos as $nombre => $campo) {
                if ($campo['solo_crear'] ?? false) {
                    unset($datos[$nombre]);
                }
            }
        }

        return $datos;
    }
}
