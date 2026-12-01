-- =====================================================================
--  OBRA CONTROL — 08 DATOS INICIALES (catálogos y parámetros)
--  Requiere: 01 y 02
-- ---------------------------------------------------------------------
--  Se puede ejecutar varias veces: si el registro ya existe, se
--  actualiza (ON DUPLICATE KEY UPDATE) en lugar de fallar.
--  Para agregar un tipo, material o parámetro: agregue una línea aquí
--  y vuelva a ejecutar el archivo.
-- =====================================================================

USE obracontrol;

-- ---------------------------------------------------------------------
-- Parámetros del sistema (los leen triggers y procedimientos)
-- ---------------------------------------------------------------------
INSERT INTO t_parametro (codigo, valor, tipo_dato, descripcion) VALUES
    ('DIAS_RESPUESTA_ENTIDAD',   '7',  'ENTERO',
     'Días que tiene cada parte para responder una solicitud o cotización antes de que expire'),
    ('MAX_VERSIONES_COTIZACION', '3',  'ENTERO',
     'Número máximo de versiones de cotización por solicitud a entidad'),
    ('DIAS_RETENCION_BITACORA',  '90', 'ENTERO',
     'Días que se conservan los registros de t_bitacora_proceso')
AS nuevo
ON DUPLICATE KEY UPDATE descripcion = nuevo.descripcion,
                        tipo_dato   = nuevo.tipo_dato;
-- (el valor NO se sobreescribe: si alguien lo cambió, se respeta)

-- ---------------------------------------------------------------------
-- Roles de la aplicación
-- ---------------------------------------------------------------------
INSERT INTO t_rol (nombre_rol, descripcion) VALUES
    ('CLIENTE',       'Persona natural o jurídica que solicita y sigue obras'),
    ('ADMIN_ENTIDAD', 'Administrador de una entidad contratista'),
    ('LIDER_OBRA',    'Trabajador que lidera la ejecución de una obra'),
    ('TRABAJADOR',    'Trabajador de una entidad asignado a actividades'),
    ('SUPER_ADMIN',   'Gestiona entidades, cuentas, catálogos y parámetros')
AS nuevo
ON DUPLICATE KEY UPDATE descripcion = nuevo.descripcion;

-- ---------------------------------------------------------------------
-- Tipos de archivo y tamaño máximo (MB)
-- ---------------------------------------------------------------------
INSERT INTO t_tipo_evidencia (codigo, descripcion, tamano_max_mb) VALUES
    ('FOTO',      'Fotografía',                      10),
    ('VIDEO',     'Video',                          100),
    ('DOCUMENTO', 'Documento (PDF, planos, actas)',  20)
AS nuevo
ON DUPLICATE KEY UPDATE descripcion = nuevo.descripcion;

-- ---------------------------------------------------------------------
-- Tipos de novedad
-- ---------------------------------------------------------------------
INSERT INTO t_tipo_novedad
    (codigo, descripcion, permite_extension, requiere_adjunto, es_interna, autor_permitido)
VALUES
    ('CLIMA',               'Condiciones climáticas que afectan la obra', TRUE,  TRUE,  FALSE, 'LIDER'),
    ('FALTA_MATERIAL',      'Falta o retraso de materiales',              TRUE,  FALSE, TRUE,  'LIDER'),
    ('AUSENCIA_PERSONAL',   'Ausencia de personal',                       TRUE,  FALSE, TRUE,  'LIDER'),
    ('ACCIDENTE',           'Accidente en la obra',                       TRUE,  TRUE,  FALSE, 'LIDER'),
    ('DANO_EQUIPO',         'Daño de equipo o herramienta',               FALSE, TRUE,  FALSE, 'LIDER'),
    ('CAMBIO_ALCANCE',      'Cambio en el alcance del trabajo',           TRUE,  FALSE, FALSE, 'LIDER'),
    ('OBSERVACION_CLIENTE', 'Observación o reclamo del cliente',          FALSE, TRUE,  FALSE, 'CLIENTE'),
    ('OTRO',                'Otra novedad',                               FALSE, FALSE, FALSE, 'AMBOS')
AS nuevo
ON DUPLICATE KEY UPDATE descripcion = nuevo.descripcion;

-- ---------------------------------------------------------------------
-- Materiales: «Otro» es obligatorio; el resto es un catálogo de ejemplo
-- ---------------------------------------------------------------------
INSERT INTO t_material (nombre, tipo, unidad_medida) VALUES
    ('Otro',                  'OTRO',         'unidad'),
    ('Cemento gris',          'MATERIAL',     'bulto 50 kg'),
    ('Arena de río',          'MATERIAL',     'm3'),
    ('Varilla corrugada',     'MATERIAL',     'unidad 6 m'),
    ('Bloque de concreto',    'MATERIAL',     'unidad'),
    ('Pintura tipo 1',        'MATERIAL',     'galón'),
    ('Mano de obra oficial',  'MANO_DE_OBRA', 'día'),
    ('Mano de obra ayudante', 'MANO_DE_OBRA', 'día')
AS nuevo
ON DUPLICATE KEY UPDATE unidad_medida = nuevo.unidad_medida;

-- =====================================================================
-- FIN 08_datos_iniciales.sql
-- =====================================================================