{{-- Mensajes de la sesión: session('ok') en verde y session('error') en rojo (incluye los errores de los triggers). --}}
@if (session('error'))
    <div class="alerta alerta-error" role="alert">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/></svg>
        <span>{{ session('error') }}</span>
    </div>
@endif

@if (session('ok'))
    <div class="alerta alerta-ok" role="status">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="m8 12 3 3 5-6"/></svg>
        <span>{{ session('ok') }}</span>
    </div>
@endif
