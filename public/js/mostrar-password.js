// =========================================================
// ObraControl – Mostrar / ocultar contraseña
// Funciona con cualquier .toggle-password que esté dentro de
// un .password-wrap (login) o un .campo-clave (registro),
// junto a su input. Se activa con clic, Enter o espacio.
// El login y el registro ya no se hacen aquí: los valida Laravel.
// =========================================================

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.toggle-password').forEach((boton) => {
        const input = boton.closest('.password-wrap, .campo-clave').querySelector('input');

        const cambiar = () => {
            const mostrar = input.type === 'password';
            input.type = mostrar ? 'text' : 'password';

            const texto = mostrar ? 'Ocultar contraseña' : 'Mostrar contraseña';
            boton.setAttribute('aria-label', texto);
            boton.setAttribute('title', texto);
        };

        boton.addEventListener('click', cambiar);
        boton.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                cambiar();
            }
        });
    });
});
