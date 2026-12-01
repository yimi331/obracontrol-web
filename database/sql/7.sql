-- =====================================================================
--  OBRA CONTROL — 02 RESTRICCIONES E ÍNDICES
--  Requiere: 01_tablas.sql
-- ---------------------------------------------------------------------
--  Todas las reglas de integridad, agrupadas por tabla y con nombre.
--  Para cambiar una regla después:
--      ALTER TABLE t_x DROP CHECK chk_x_regla;        -- quitar un CHECK
--      ALTER TABLE t_x DROP FOREIGN KEY fk_x_y;        -- quitar una FK
--      ALTER TABLE t_x DROP INDEX uq_x_campo;          -- quitar un UNIQUE
--  y luego volver a crearla con el ALTER TABLE ... ADD CONSTRAINT de aquí.
-- ---------------------------------------------------------------------
--  Notas de MySQL
--    · Los CHECK solo se aplican desde MySQL 8.0.16.
--    · Un CHECK solo ve la fila que se guarda. Las reglas que miran
--      otra tabla están en 05_triggers.sql.
--    · Una columna con ON DELETE CASCADE no puede usarse en un CHECK.
-- =====================================================================

USE obracontrol;


-- =====================================================================
-- t_parametro / t_bitacora_proceso
-- =====================================================================
ALTER TABLE t_parametro
    ADD CONSTRAINT chk_parametro_codigo    CHECK (REGEXP_LIKE(codigo, '^[A-Z0-9_]+$', 'c')),
    ADD CONSTRAINT chk_parametro_tipo_dato CHECK (tipo_dato IN ('ENTERO', 'DECIMAL', 'TEXTO')),
    ADD CONSTRAINT chk_parametro_entero
        CHECK (tipo_dato <> 'ENTERO'  OR REGEXP_LIKE(valor, '^-?[0-9]+$')),
    ADD CONSTRAINT chk_parametro_decimal
        CHECK (tipo_dato <> 'DECIMAL' OR REGEXP_LIKE(valor, '^-?[0-9]+([.][0-9]+)?$'));

ALTER TABLE t_bitacora_proceso
    ADD CONSTRAINT chk_bitacora_resultado CHECK (resultado IN ('OK', 'ERROR')),
    ADD CONSTRAINT chk_bitacora_fechas    CHECK (fecha_fin >= fecha_inicio),
    ADD CONSTRAINT chk_bitacora_filas     CHECK (filas_afectadas >= 0);


-- =====================================================================
-- t_rol
-- =====================================================================
ALTER TABLE t_rol
    ADD CONSTRAINT uq_rol_nombre         UNIQUE (nombre_rol),
    ADD CONSTRAINT chk_rol_nombre_formato CHECK (REGEXP_LIKE(nombre_rol, '^[A-Z_]+$', 'c'));


-- =====================================================================
-- t_usuario
-- =====================================================================
ALTER TABLE t_usuario
    ADD CONSTRAINT uq_usuario_correo UNIQUE (correo),
    ADD CONSTRAINT fk_usuario_rol FOREIGN KEY (id_rol) REFERENCES t_rol (id_rol),
    -- correo en minúsculas y con formato válido
    ADD CONSTRAINT chk_usuario_correo_formato
        CHECK (REGEXP_LIKE(correo, '^[a-z0-9._%+-]+@[a-z0-9.-]+[.][a-z]{2,}$', 'c')),
    -- se guarda el hash (BCrypt = 60 caracteres), nunca la contraseña
    ADD CONSTRAINT chk_usuario_hash_longitud CHECK (CHAR_LENGTH(password_hash) >= 60),
    ADD CONSTRAINT chk_usuario_estado CHECK (estado IN ('ACTIVO', 'SUSPENDIDO')),
    -- si aceptó el tratamiento de datos debe quedar fecha y versión; si no, ninguna
    ADD CONSTRAINT chk_usuario_aceptacion_datos CHECK (
        acepta_tratamiento_datos =
            (fecha_aceptacion_datos IS NOT NULL AND version_politica IS NOT NULL));


-- =====================================================================
-- t_entidad
-- =====================================================================
ALTER TABLE t_entidad
    ADD CONSTRAINT uq_entidad_admin UNIQUE (id_usuario_admin),   -- un admin = una entidad
    ADD CONSTRAINT uq_entidad_nit   UNIQUE (nit),
    ADD CONSTRAINT fk_entidad_usuario FOREIGN KEY (id_usuario_admin)
        REFERENCES t_usuario (id_usuario),
    ADD CONSTRAINT chk_entidad_razon_social CHECK (TRIM(razon_social) <> ''),
    ADD CONSTRAINT chk_entidad_estado CHECK (estado_verificacion IN
        ('BORRADOR', 'PENDIENTE', 'VERIFICADA', 'RECHAZADA')),
    -- NIT colombiano: 8 a 10 dígitos + guion + dígito de verificación
    ADD CONSTRAINT chk_entidad_nit_formato
        CHECK (nit IS NULL OR REGEXP_LIKE(nit, '^[0-9]{8,10}-[0-9]$')),
    ADD CONSTRAINT chk_entidad_telefono_formato CHECK (
        telefono_contacto IS NULL OR REGEXP_LIKE(telefono_contacto, '^([+]57)?[0-9]{7,10}$')),
    -- el borrador puede ir incompleto; al enviarlo todo es obligatorio
    ADD CONSTRAINT chk_entidad_completa_al_enviar CHECK (
        estado_verificacion = 'BORRADOR'
        OR (nit IS NOT NULL AND certificado_url IS NOT NULL
            AND descripcion IS NOT NULL AND telefono_contacto IS NOT NULL)),
    ADD CONSTRAINT chk_entidad_motivo_rechazo
        CHECK (estado_verificacion <> 'RECHAZADA' OR motivo_rechazo IS NOT NULL),
    ADD CONSTRAINT chk_entidad_calificacion
        CHECK (calificacion_promedio IS NULL OR calificacion_promedio BETWEEN 1 AND 5);


-- =====================================================================
-- t_cliente
-- =====================================================================
ALTER TABLE t_cliente
    ADD CONSTRAINT uq_cliente_documento UNIQUE (documento),
    ADD CONSTRAINT uq_cliente_usuario   UNIQUE (id_usuario),       -- 1:1 con t_usuario
    ADD CONSTRAINT fk_cliente_usuario FOREIGN KEY (id_usuario)
        REFERENCES t_usuario (id_usuario),
    ADD CONSTRAINT chk_cliente_tipo_persona CHECK (tipo_persona IN ('NATURAL', 'JURIDICA')),
    ADD CONSTRAINT chk_cliente_nombre CHECK (TRIM(nombre_razon_social) <> ''),
    ADD CONSTRAINT chk_cliente_documento_formato
        CHECK (REGEXP_LIKE(documento, '^[0-9]{5,12}(-[0-9])?$')),
    -- persona jurídica = NIT con dígito de verificación
    ADD CONSTRAINT chk_cliente_juridica_nit
        CHECK (tipo_persona <> 'JURIDICA' OR REGEXP_LIKE(documento, '-[0-9]$')),
    ADD CONSTRAINT chk_cliente_telefono_formato
        CHECK (REGEXP_LIKE(telefono, '^([+]57)?[0-9]{7,10}$'));


-- =====================================================================
-- t_trabajador
-- =====================================================================
ALTER TABLE t_trabajador
    ADD CONSTRAINT uq_trabajador_usuario UNIQUE (id_usuario),   -- 1:1 con t_usuario
    ADD CONSTRAINT fk_trabajador_usuario FOREIGN KEY (id_usuario)
        REFERENCES t_usuario (id_usuario),
    ADD CONSTRAINT fk_trabajador_entidad FOREIGN KEY (id_entidad)
        REFERENCES t_entidad (id_entidad),
    ADD CONSTRAINT chk_trabajador_nombre CHECK (TRIM(nombre) <> ''),
    ADD CONSTRAINT chk_trabajador_foto   CHECK (TRIM(foto_url) <> ''),
    ADD CONSTRAINT chk_trabajador_estado CHECK (estado IN ('ACTIVO', 'RETIRADO'));


-- =====================================================================
-- Catálogos
-- =====================================================================
ALTER TABLE t_tipo_evidencia
    ADD CONSTRAINT chk_tipo_evidencia_codigo CHECK (REGEXP_LIKE(codigo, '^[A-Z_]+$', 'c')),
    ADD CONSTRAINT chk_tipo_evidencia_tamano CHECK (tamano_max_mb > 0);

ALTER TABLE t_tipo_novedad
    ADD CONSTRAINT chk_tipo_novedad_codigo CHECK (REGEXP_LIKE(codigo, '^[A-Z_]+$', 'c')),
    ADD CONSTRAINT chk_tipo_novedad_autor
        CHECK (autor_permitido IN ('LIDER', 'CLIENTE', 'AMBOS')),
    -- solo el líder pide extensiones de plazo y registra novedades internas
    ADD CONSTRAINT chk_tipo_novedad_extension_lider
        CHECK (NOT permite_extension OR autor_permitido = 'LIDER'),
    ADD CONSTRAINT chk_tipo_novedad_interna_lider
        CHECK (NOT es_interna OR autor_permitido = 'LIDER');

ALTER TABLE t_material
    ADD CONSTRAINT uq_material_nombre UNIQUE (nombre),
    ADD CONSTRAINT chk_material_nombre CHECK (TRIM(nombre) <> ''),
    ADD CONSTRAINT chk_material_tipo   CHECK (tipo IN ('MATERIAL', 'MANO_DE_OBRA', 'OTRO')),
    ADD CONSTRAINT chk_material_unidad CHECK (TRIM(unidad_medida) <> ''),
    ADD CONSTRAINT chk_material_estado CHECK (estado IN ('ACTIVO', 'INACTIVO')),
    -- la opción «Otro» siempre debe estar disponible
    ADD CONSTRAINT chk_material_otro_activo CHECK (nombre <> 'Otro' OR estado = 'ACTIVO');


-- =====================================================================
-- t_solicitud / t_adjunto_solicitud / t_solicitud_entidad
-- =====================================================================
ALTER TABLE t_solicitud
    ADD CONSTRAINT fk_solicitud_cliente FOREIGN KEY (id_cliente)
        REFERENCES t_cliente (id_cliente),
    ADD CONSTRAINT chk_solicitud_tipo_obra   CHECK (TRIM(tipo_obra) <> ''),
    ADD CONSTRAINT chk_solicitud_descripcion CHECK (TRIM(descripcion) <> ''),
    ADD CONSTRAINT chk_solicitud_direccion   CHECK (TRIM(direccion_obra) <> ''),
    ADD CONSTRAINT chk_solicitud_presupuesto CHECK (presupuesto_estimado > 0);

-- tipo_archivo apunta al catálogo: un tipo nuevo se agrega con un INSERT
ALTER TABLE t_adjunto_solicitud
    ADD CONSTRAINT fk_adjunto_solicitud_solicitud FOREIGN KEY (id_solicitud)
        REFERENCES t_solicitud (id_solicitud) ON DELETE CASCADE,
    ADD CONSTRAINT fk_adjunto_solicitud_tipo FOREIGN KEY (tipo_archivo)
        REFERENCES t_tipo_evidencia (codigo) ON UPDATE CASCADE,
    ADD CONSTRAINT chk_adjunto_solicitud_url    CHECK (TRIM(url_archivo) <> ''),
    ADD CONSTRAINT chk_adjunto_solicitud_tamano CHECK (tamano_mb > 0);

ALTER TABLE t_solicitud_entidad
    ADD CONSTRAINT uq_solicitud_entidad UNIQUE (id_solicitud, id_entidad),
    ADD CONSTRAINT fk_solicitud_entidad_solicitud FOREIGN KEY (id_solicitud)
        REFERENCES t_solicitud (id_solicitud),
    ADD CONSTRAINT fk_solicitud_entidad_entidad FOREIGN KEY (id_entidad)
        REFERENCES t_entidad (id_entidad),
    ADD CONSTRAINT chk_solicitud_entidad_estado CHECK (estado IN
        ('PENDIENTE', 'APROBADA', 'RECHAZADA', 'EXPIRADA', 'CANCELADA')),
    ADD CONSTRAINT chk_solicitud_entidad_motivo
        CHECK (estado <> 'RECHAZADA' OR motivo_rechazo IS NOT NULL),
    -- mientras espera respuesta siempre tiene fecha de vencimiento
    ADD CONSTRAINT chk_solicitud_entidad_limite
        CHECK (estado NOT IN ('PENDIENTE', 'APROBADA') OR fecha_limite_respuesta IS NOT NULL);


-- =====================================================================
-- t_cotizacion / t_item_cotizacion
-- =====================================================================
ALTER TABLE t_cotizacion
    ADD CONSTRAINT uq_cotizacion_version UNIQUE (id_solicitud_entidad, version),
    -- una sola cotización PENDIENTE por solicitud a entidad
    ADD CONSTRAINT uq_cotizacion_pendiente UNIQUE (id_solicitud_entidad, flag_pendiente),
    ADD CONSTRAINT fk_cotizacion_solicitud_entidad FOREIGN KEY (id_solicitud_entidad)
        REFERENCES t_solicitud_entidad (id_solicitud_entidad),
    -- el máximo de versiones lo controla el trigger con t_parametro
    ADD CONSTRAINT chk_cotizacion_version    CHECK (version >= 1),
    ADD CONSTRAINT chk_cotizacion_monto      CHECK (monto_total >= 0),
    ADD CONSTRAINT chk_cotizacion_plazo      CHECK (plazo_estimado > 0),
    ADD CONSTRAINT chk_cotizacion_tipo_plazo CHECK (tipo_plazo IN ('HABILES', 'CALENDARIO')),
    ADD CONSTRAINT chk_cotizacion_estado CHECK (estado IN
        ('PENDIENTE', 'ACEPTADA', 'RECHAZADA', 'SIN_ACUERDO', 'CANCELADA')),
    ADD CONSTRAINT chk_cotizacion_motivo
        CHECK (estado <> 'RECHAZADA' OR motivo_rechazo IS NOT NULL);

ALTER TABLE t_item_cotizacion
    ADD CONSTRAINT fk_item_cotizacion_cotizacion FOREIGN KEY (id_cotizacion)
        REFERENCES t_cotizacion (id_cotizacion) ON DELETE CASCADE,
    -- un material usado no se borra: se desactiva
    ADD CONSTRAINT fk_item_cotizacion_material FOREIGN KEY (id_material)
        REFERENCES t_material (id_material) ON DELETE RESTRICT,
    ADD CONSTRAINT chk_item_cotizacion_cantidad CHECK (cantidad > 0),
    ADD CONSTRAINT chk_item_cotizacion_valor    CHECK (valor_unitario > 0),
    ADD CONSTRAINT chk_item_cotizacion_detalle  CHECK (detalle IS NULL OR TRIM(detalle) <> '');


-- =====================================================================
-- t_obra
-- =====================================================================
ALTER TABLE t_obra
    ADD CONSTRAINT uq_obra_cotizacion UNIQUE (id_cotizacion),     -- una obra por cotización
    ADD CONSTRAINT fk_obra_cotizacion FOREIGN KEY (id_cotizacion)
        REFERENCES t_cotizacion (id_cotizacion),
    ADD CONSTRAINT fk_obra_lider FOREIGN KEY (id_lider)
        REFERENCES t_trabajador (id_trabajador),
    ADD CONSTRAINT chk_obra_fechas     CHECK (fecha_fin_estimada > fecha_inicio),
    ADD CONSTRAINT chk_obra_porcentaje CHECK (porcentaje_avance BETWEEN 0 AND 100),
    ADD CONSTRAINT chk_obra_estado CHECK (estado IN
        ('EN_EJECUCION', 'FINALIZADA_LIDER', 'APROBADA_ENTIDAD', 'APROBADA_CLIENTE', 'CERRADA'));


-- =====================================================================
-- t_cronograma / t_actividad / t_actividad_trabajador
-- =====================================================================
ALTER TABLE t_cronograma
    ADD CONSTRAINT uq_cronograma_version  UNIQUE (id_obra, version),
    -- un solo cronograma vigente y un solo borrador por obra
    ADD CONSTRAINT uq_cronograma_vigente  UNIQUE (id_obra, flag_publicado),
    ADD CONSTRAINT uq_cronograma_borrador UNIQUE (id_obra, flag_borrador),
    ADD CONSTRAINT fk_cronograma_obra FOREIGN KEY (id_obra) REFERENCES t_obra (id_obra),
    ADD CONSTRAINT chk_cronograma_version CHECK (version >= 1),
    ADD CONSTRAINT chk_cronograma_estado
        CHECK (estado IN ('BORRADOR', 'PUBLICADO', 'REEMPLAZADO')),
    -- solo el borrador no tiene fecha de publicación
    ADD CONSTRAINT chk_cronograma_publicacion
        CHECK ((estado = 'BORRADOR') = (fecha_publicacion IS NULL));

ALTER TABLE t_actividad
    ADD CONSTRAINT fk_actividad_cronograma FOREIGN KEY (id_cronograma)
        REFERENCES t_cronograma (id_cronograma) ON DELETE CASCADE,
    ADD CONSTRAINT chk_actividad_nombre CHECK (TRIM(nombre) <> ''),
    ADD CONSTRAINT chk_actividad_fechas CHECK (fecha_fin >= fecha_inicio),
    ADD CONSTRAINT chk_actividad_estado
        CHECK (estado IN ('PENDIENTE', 'EN_CURSO', 'COMPLETADA'));

ALTER TABLE t_actividad_trabajador
    ADD CONSTRAINT uq_actividad_trabajador  UNIQUE (id_actividad, id_trabajador),
    -- máximo un RESPONSABLE por actividad
    ADD CONSTRAINT uq_actividad_responsable UNIQUE (id_actividad, flag_responsable),
    ADD CONSTRAINT fk_actividad_trabajador_actividad FOREIGN KEY (id_actividad)
        REFERENCES t_actividad (id_actividad) ON DELETE CASCADE,
    ADD CONSTRAINT fk_actividad_trabajador_trabajador FOREIGN KEY (id_trabajador)
        REFERENCES t_trabajador (id_trabajador),
    ADD CONSTRAINT chk_actividad_trabajador_rol
        CHECK (rol_en_actividad IN ('RESPONSABLE', 'APOYO'));


-- =====================================================================
-- t_avance_obra / t_evidencia
-- =====================================================================
ALTER TABLE t_avance_obra
    ADD CONSTRAINT uq_avance_obra_numero UNIQUE (id_actividad, numero_avance),
    ADD CONSTRAINT fk_avance_obra_obra FOREIGN KEY (id_obra) REFERENCES t_obra (id_obra),
    ADD CONSTRAINT fk_avance_obra_actividad FOREIGN KEY (id_actividad)
        REFERENCES t_actividad (id_actividad),
    ADD CONSTRAINT chk_avance_obra_numero CHECK (numero_avance >= 1),
    ADD CONSTRAINT chk_avance_obra_titulo CHECK (TRIM(titulo) <> ''),
    ADD CONSTRAINT chk_avance_obra_porcentaje CHECK (
        porcentaje_registrado IS NULL OR porcentaje_registrado BETWEEN 0 AND 100),
    ADD CONSTRAINT chk_avance_obra_notificacion
        CHECK (notificado = (fecha_notificacion IS NOT NULL));

ALTER TABLE t_evidencia
    ADD CONSTRAINT fk_evidencia_avance FOREIGN KEY (id_avance)
        REFERENCES t_avance_obra (id_avance) ON DELETE CASCADE,
    ADD CONSTRAINT fk_evidencia_tipo FOREIGN KEY (tipo_evidencia)
        REFERENCES t_tipo_evidencia (codigo) ON UPDATE CASCADE,
    ADD CONSTRAINT chk_evidencia_url    CHECK (TRIM(url_archivo) <> ''),
    ADD CONSTRAINT chk_evidencia_tamano CHECK (tamano_mb > 0);


-- =====================================================================
-- t_novedad / t_adjunto_novedad
-- =====================================================================
ALTER TABLE t_novedad
    ADD CONSTRAINT fk_novedad_obra FOREIGN KEY (id_obra) REFERENCES t_obra (id_obra),
    ADD CONSTRAINT fk_novedad_tipo FOREIGN KEY (tipo_novedad)
        REFERENCES t_tipo_novedad (codigo) ON UPDATE CASCADE,
    ADD CONSTRAINT fk_novedad_usuario FOREIGN KEY (id_usuario)
        REFERENCES t_usuario (id_usuario),
    ADD CONSTRAINT chk_novedad_descripcion CHECK (TRIM(descripcion) <> ''),
    ADD CONSTRAINT chk_novedad_estado
        CHECK (estado IN ('ABIERTA', 'CERRADA', 'APROBADA', 'RECHAZADA')),
    ADD CONSTRAINT chk_novedad_decision_entidad_valor
        CHECK (decision_entidad IN ('PENDIENTE', 'APROBADA', 'RECHAZADA')),
    ADD CONSTRAINT chk_novedad_decision_cliente_valor
        CHECK (decision_cliente IN ('PENDIENTE', 'APROBADA', 'RECHAZADA')),
    -- extensión de plazo
    ADD CONSTRAINT chk_novedad_dias CHECK (dias_solicitados IS NULL OR dias_solicitados > 0),
    ADD CONSTRAINT chk_novedad_extension_visible
        CHECK (dias_solicitados IS NULL OR visible_cliente),
    -- quién decide: extensión -> entidad y cliente; interna -> solo entidad;
    --               informativa -> nadie
    ADD CONSTRAINT chk_novedad_aplica_decision_cliente
        CHECK ((dias_solicitados IS NOT NULL) = (decision_cliente IS NOT NULL)),
    ADD CONSTRAINT chk_novedad_aplica_decision_entidad
        CHECK ((dias_solicitados IS NOT NULL OR NOT visible_cliente)
               = (decision_entidad IS NOT NULL)),
    -- el cliente decide solo después de que la entidad aprobó
    ADD CONSTRAINT chk_novedad_orden_decision CHECK (
        decision_cliente IS NULL OR decision_cliente = 'PENDIENTE'
        OR COALESCE(decision_entidad, '') = 'APROBADA'),
    ADD CONSTRAINT chk_novedad_estado_segun_tipo CHECK (
        (decision_entidad IS NULL     AND estado IN ('ABIERTA', 'CERRADA'))
     OR (decision_entidad IS NOT NULL AND estado IN ('ABIERTA', 'APROBADA', 'RECHAZADA'))),
    ADD CONSTRAINT chk_novedad_aprobada CHECK (
        estado <> 'APROBADA'
        OR (COALESCE(decision_entidad, '') = 'APROBADA'
            AND COALESCE(decision_cliente, 'APROBADA') = 'APROBADA')),
    ADD CONSTRAINT chk_novedad_rechazada CHECK (
        estado <> 'RECHAZADA'
        OR COALESCE(decision_entidad, '') = 'RECHAZADA'
        OR COALESCE(decision_cliente, '') = 'RECHAZADA'),
    -- toda decisión y todo cierre llevan observación
    ADD CONSTRAINT chk_novedad_obs_entidad CHECK (
        decision_entidad IS NULL OR decision_entidad = 'PENDIENTE'
        OR observacion_entidad IS NOT NULL),
    ADD CONSTRAINT chk_novedad_obs_cliente CHECK (
        decision_cliente IS NULL OR decision_cliente = 'PENDIENTE'
        OR observacion_cliente IS NOT NULL),
    ADD CONSTRAINT chk_novedad_obs_cierre
        CHECK (estado <> 'CERRADA' OR observacion_cierre IS NOT NULL),
    ADD CONSTRAINT chk_novedad_fecha_resolucion
        CHECK ((estado = 'ABIERTA') = (fecha_resolucion IS NULL));

ALTER TABLE t_adjunto_novedad
    ADD CONSTRAINT fk_adjunto_novedad_novedad FOREIGN KEY (id_novedad)
        REFERENCES t_novedad (id_novedad) ON DELETE CASCADE,
    ADD CONSTRAINT fk_adjunto_novedad_tipo FOREIGN KEY (tipo_archivo)
        REFERENCES t_tipo_evidencia (codigo) ON UPDATE CASCADE,
    ADD CONSTRAINT chk_adjunto_novedad_url    CHECK (TRIM(url_archivo) <> ''),
    ADD CONSTRAINT chk_adjunto_novedad_tamano CHECK (tamano_mb > 0);


-- =====================================================================
-- t_resena
-- =====================================================================
ALTER TABLE t_resena
    ADD CONSTRAINT uq_resena_obra UNIQUE (id_obra),              -- una reseña por obra
    ADD CONSTRAINT fk_resena_obra FOREIGN KEY (id_obra) REFERENCES t_obra (id_obra),
    ADD CONSTRAINT chk_resena_estrellas   CHECK (calificacion_estrellas BETWEEN 1 AND 5),
    ADD CONSTRAINT chk_resena_comentario  CHECK (comentario IS NULL OR TRIM(comentario) <> '');


-- =====================================================================
-- ÍNDICES DE CONSULTA
-- InnoDB ya crea un índice por cada FK; estos cubren filtros frecuentes.
-- =====================================================================
CREATE INDEX ix_usuario_estado            ON t_usuario (estado);
CREATE INDEX ix_entidad_estado            ON t_entidad (estado_verificacion);
CREATE INDEX ix_solicitud_entidad_entidad ON t_solicitud_entidad (id_entidad, estado);
CREATE INDEX ix_solicitud_entidad_limite  ON t_solicitud_entidad (estado, fecha_limite_respuesta);
CREATE INDEX ix_obra_estado               ON t_obra (estado);
CREATE INDEX ix_actividad_estado          ON t_actividad (id_cronograma, estado);
CREATE INDEX ix_avance_obra_fecha         ON t_avance_obra (id_obra, fecha_avance);
CREATE INDEX ix_avance_notificado         ON t_avance_obra (notificado);
CREATE INDEX ix_novedad_obra_estado       ON t_novedad (id_obra, estado);
CREATE INDEX ix_bitacora_proceso_fecha    ON t_bitacora_proceso (proceso, fecha_inicio);

-- =====================================================================
-- FIN 02_restricciones.sql
-- =====================================================================