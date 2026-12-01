{{--
  Selector de fotos y adjuntos con cámara.
  "Tomar foto" abre la cámara del celular (capture); en el computador abre el
  explorador. Las fotos se van sumando (no se reemplazan) hasta el máximo, con
  miniatura y botón para quitar cada una. Todo viaja en el input "{nombre}[]".

  Uso: <x-selector-fotos nombre="archivos" :maximo="10" />
--}}
@props(['nombre' => 'archivos', 'maximo' => 10, 'accept' => 'image/*,video/*,.pdf'])

<div class="selector-fotos" data-selector-fotos data-maximo="{{ $maximo }}">
  <div class="selector-fotos__botones">
    <label class="boton boton--secundario boton--pequeno">
      <x-icono nombre="foto" /> Tomar foto
      <input type="file" accept="image/*" capture="environment" hidden data-camara>
    </label>
    <label class="boton boton--secundario boton--pequeno">
      <x-icono nombre="clip" /> Elegir archivos
      <input type="file" accept="{{ $accept }}" multiple hidden data-galeria>
    </label>
  </div>
  {{-- El que se envía: lo llena el script con todo lo elegido --}}
  <input type="file" name="{{ $nombre }}[]" multiple hidden data-envio>
  <div class="selector-fotos__miniaturas" data-miniaturas></div>
  <span class="ayuda" data-contador>0 de {{ $maximo }} archivos</span>
</div>

@once
  <script>
    document.addEventListener('DOMContentLoaded', () => {
      document.querySelectorAll('[data-selector-fotos]').forEach((caja) => {
        const maximo = parseInt(caja.dataset.maximo, 10) || 10;
        const envio = caja.querySelector('[data-envio]');
        const miniaturas = caja.querySelector('[data-miniaturas]');
        const contador = caja.querySelector('[data-contador]');
        const archivos = [];

        const sincronizar = () => {
          const dt = new DataTransfer();
          archivos.forEach((f) => dt.items.add(f));
          envio.files = dt.files;

          miniaturas.innerHTML = '';
          archivos.forEach((f, i) => {
            const item = document.createElement('div');
            item.className = 'selector-fotos__item';
            if (f.type.startsWith('image/')) {
              const img = document.createElement('img');
              img.src = URL.createObjectURL(f);
              img.onload = () => URL.revokeObjectURL(img.src);
              img.alt = f.name;
              item.appendChild(img);
            } else {
              const nombre = document.createElement('span');
              nombre.className = 'selector-fotos__nombre';
              nombre.textContent = f.name;
              item.appendChild(nombre);
            }
            const quitar = document.createElement('button');
            quitar.type = 'button';
            quitar.className = 'selector-fotos__quitar';
            quitar.setAttribute('aria-label', 'Quitar ' + f.name);
            quitar.textContent = '×';
            quitar.onclick = () => { archivos.splice(i, 1); sincronizar(); };
            item.appendChild(quitar);
            miniaturas.appendChild(item);
          });

          contador.textContent = `${archivos.length} de ${maximo} archivos`;
          caja.querySelectorAll('[data-camara], [data-galeria]').forEach((inp) => {
            inp.disabled = archivos.length >= maximo;
            inp.closest('label').classList.toggle('boton--deshabilitado', inp.disabled);
          });
        };

        caja.querySelectorAll('[data-camara], [data-galeria]').forEach((inp) => {
          inp.addEventListener('change', () => {
            for (const f of inp.files) {
              if (archivos.length >= maximo) break;
              archivos.push(f);
            }
            inp.value = '';
            sincronizar();
          });
        });
      });
    });
  </script>
@endonce
