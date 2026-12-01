<?php

/*
|--------------------------------------------------------------------------
| Configuración propia de Obra Control
|--------------------------------------------------------------------------
| Se lee con config('obracontrol.clave'). Ejemplo:
|     config('obracontrol.version_politica')  → '1.0'
*/

return [

    // Versión de la Política de Tratamiento de Datos (Ley 1581) que acepta
    // cada usuario al registrarse. Se guarda en t_usuario.version_politica.
    // Si la política cambia, se sube este número en el .env.
    'version_politica' => env('VERSION_POLITICA', '1.0'),

];
