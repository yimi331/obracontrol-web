{{-- Paginación propia con el diseño de ObraControl. Uso: {{ $registros->links('partes.paginacion') }} --}}
@if ($paginator->hasPages())
  <nav class="paginas" aria-label="Paginación">
    <span class="texto-mini">Mostrando {{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} de {{ $paginator->total() }}</span>
    <div class="paginas__botones">
      @if ($paginator->onFirstPage())
        <span class="pagina-boton deshabilitado">‹</span>
      @else
        <a class="pagina-boton" href="{{ $paginator->previousPageUrl() }}" rel="prev">‹</a>
      @endif
      @foreach ($elements as $element)
        @if (is_string($element)) <span class="pagina-boton deshabilitado">…</span> @endif
        @if (is_array($element))
          @foreach ($element as $page => $url)
            @if ($page == $paginator->currentPage())
              <span class="pagina-boton activa">{{ $page }}</span>
            @else
              <a class="pagina-boton" href="{{ $url }}">{{ $page }}</a>
            @endif
          @endforeach
        @endif
      @endforeach
      @if ($paginator->hasMorePages())
        <a class="pagina-boton" href="{{ $paginator->nextPageUrl() }}" rel="next">›</a>
      @else
        <span class="pagina-boton deshabilitado">›</span>
      @endif
    </div>
  </nav>
@endif
