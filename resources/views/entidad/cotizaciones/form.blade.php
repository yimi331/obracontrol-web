{{--
  Formulario de cotización con filas dinámicas: "Agregar ítem" suma filas y el total se
  calcula mientras se escribe (JavaScript al final). Sin JavaScript funciona igual con
  las filas que vienen dibujadas; las filas sin material se ignoran al guardar.
  Nombres de los campos: items[N][id_material], items[N][detalle], items[N][cantidad], items[N][valor_unitario].
--}}
@extends('layouts.app')
@section('titulo', 'Nueva cotización')

@section('contenido')
  @php
    $filas = old('items', $anterior?->items->map->only(['id_material', 'detalle', 'cantidad', 'valor_unitario'])->all() ?? []);
    $filas = array_values($filas);
    if (count($filas) < 3) { $filas = array_pad($filas, 3, []); }
  @endphp

  <x-encabezado :titulo="'Cotización para: ' . $envio->solicitud->tipo_obra"
                :sobretitulo="$anterior ? 'Nueva versión (la anterior es la ' . $anterior->version . ')' : 'Primera versión'"
                :volver="['texto' => 'Volver a la solicitud', 'url' => route('entidad.solicitudes.show', $envio)]" />

  @if ($anterior?->motivo_rechazo)
    <div class="nota nota--amarilla" style="margin-bottom:20px"><x-icono nombre="info" /> <span><strong>El cliente pidió:</strong> {{ $anterior->motivo_rechazo }}</span></div>
  @endif

  <form action="{{ route('entidad.cotizaciones.store', $envio) }}" method="POST" id="form-cotizacion">
    @csrf
    <div class="pila">
      <section class="tarjeta">
        <div class="tarjeta__cabecera">
          <div><h3>Ítems</h3><p class="texto-mini">Para materiales que no están en la lista, elige «Otro» y escribe el detalle.</p></div>
        </div>
        <div class="tabla-contenedor">
          <table class="tabla" id="tabla-items">
            <thead><tr><th style="width:30%">Material o servicio</th><th>Detalle</th><th style="width:11%">Cantidad</th><th style="width:15%">Valor unitario</th><th class="num" style="width:13%">Subtotal</th><th></th></tr></thead>
            <tbody>
              @foreach ($filas as $i => $fila)
                <tr class="fila-item">
                  <td>
                    <select name="items[{{ $i }}][id_material]" class="control control--pequeno">
                      <option value="">— Elegir —</option>
                      @foreach ($materiales->groupBy('tipo') as $tipo => $grupo)
                        <optgroup label="{{ ['MATERIAL' => 'Materiales', 'MANO_DE_OBRA' => 'Mano de obra', 'OTRO' => 'Otro'][$tipo] ?? $tipo }}">
                          @foreach ($grupo as $material)
                            <option value="{{ $material->id_material }}" @selected(($fila['id_material'] ?? null) == $material->id_material)>{{ $material->nombre }} ({{ $material->unidad_medida }})</option>
                          @endforeach
                        </optgroup>
                      @endforeach
                    </select>
                  </td>
                  <td><input type="text" name="items[{{ $i }}][detalle]" value="{{ $fila['detalle'] ?? '' }}" class="control control--pequeno" placeholder="Opcional"></td>
                  <td><input type="number" step="0.01" min="0" name="items[{{ $i }}][cantidad]" value="{{ isset($fila['cantidad']) && $fila['cantidad'] !== '' ? (float) $fila['cantidad'] : '' }}" class="control control--pequeno dato-cantidad"></td>
                  <td><input type="number" step="1" min="0" name="items[{{ $i }}][valor_unitario]" value="{{ isset($fila['valor_unitario']) && $fila['valor_unitario'] !== '' ? (int) $fila['valor_unitario'] : '' }}" class="control control--pequeno dato-valor"></td>
                  <td class="num monto subtotal">$ 0</td>
                  <td><button type="button" class="boton boton--texto quitar-fila" title="Quitar fila"><x-icono nombre="equis" /></button></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        <div class="tarjeta__pie"><button type="button" class="boton boton--secundario boton--pequeno" id="agregar-fila"><x-icono nombre="mas" /> Agregar ítem</button></div>
      </section>

      <section class="tarjeta tarjeta--relleno">
        <div class="filas-campos" style="grid-template-columns:140px 180px 1fr auto;align-items:end;gap:20px">
            <div class="campo">
              <label for="plazo_estimado">Plazo</label>
              <input type="number" id="plazo_estimado" name="plazo_estimado" min="1" value="{{ old('plazo_estimado', $anterior?->plazo_estimado) }}" placeholder="30">
            </div>
            <div class="campo">
              <label for="tipo_plazo">Tipo de días</label>
              <select id="tipo_plazo" name="tipo_plazo">
                <option value="HABILES" @selected(old('tipo_plazo', $anterior?->tipo_plazo) === 'HABILES')>Hábiles</option>
                <option value="CALENDARIO" @selected(old('tipo_plazo', $anterior?->tipo_plazo) === 'CALENDARIO')>Calendario</option>
              </select>
            </div>
          <div style="text-align:right">
            <p class="dato__etiqueta">Total de la cotización</p>
            <p class="monto monto--grande" id="total">$ 0</p>
            <p class="texto-mini">Presupuesto del cliente: $ {{ number_format($envio->solicitud->presupuesto_estimado, 0, ',', '.') }}</p>
          </div>
          <button type="submit" class="boton boton--principal boton--grande"><x-icono nombre="flecha" /> Enviar cotización al cliente</button>
        </div>
      </section>
    </div>
  </form>

  <script>
    // Filas dinámicas y cálculo del total (solo ayuda visual: el total real lo calcula la base de datos).
    document.addEventListener('DOMContentLoaded', () => {
      const cuerpo = document.querySelector('#tabla-items tbody');
      const pesos = (n) => '$ ' + Math.round(n).toLocaleString('es-CO');

      const recalcular = () => {
        let total = 0;
        cuerpo.querySelectorAll('.fila-item').forEach((fila) => {
          const subtotal = (parseFloat(fila.querySelector('.dato-cantidad').value) || 0) * (parseFloat(fila.querySelector('.dato-valor').value) || 0);
          fila.querySelector('.subtotal').textContent = pesos(subtotal);
          total += subtotal;
        });
        document.querySelector('#total').textContent = pesos(total);
      };

      document.querySelector('#agregar-fila').addEventListener('click', () => {
        const modelo = cuerpo.querySelector('.fila-item');
        const nueva = modelo.cloneNode(true);
        const indice = Date.now();
        nueva.querySelectorAll('[name]').forEach((campo) => {
          campo.name = campo.name.replace(/items\[[^\]]+\]/, `items[${indice}]`);
          campo.value = '';
        });
        cuerpo.appendChild(nueva);
        recalcular();
      });

      cuerpo.addEventListener('click', (e) => {
        const boton = e.target.closest('.quitar-fila');
        if (!boton) return;
        if (cuerpo.querySelectorAll('.fila-item').length > 1) {
          boton.closest('.fila-item').remove();
        } else {
          boton.closest('.fila-item').querySelectorAll('[name]').forEach((c) => c.value = '');
        }
        recalcular();
      });

      cuerpo.addEventListener('input', recalcular);
      recalcular();
    });
  </script>
@endsection
