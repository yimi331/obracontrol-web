-- =====================================================================
--  OBRA CONTROL — 01 TABLAS
--  Motor:   MySQL 8.0.19 o superior
--  Versión: 2.0 (2026-11-25)
-- ---------------------------------------------------------------------
--  Este archivo solo define COLUMNAS, tipos, valores por defecto y la
--  llave primaria de cada tabla. Las llaves foráneas, únicas y CHECK
--  están en 02_restricciones.sql. Así:
--    · las tablas se pueden crear en cualquier orden;
--    · agregar o quitar una columna no obliga a tocar las reglas;
--    · una regla se cambia en un solo sitio, sin recrear la tabla.
-- ---------------------------------------------------------------------
--  Convenciones de nombres
--    t_<nombre>           tabla
--    pk_ fk_ uq_ chk_ ix_ restricción / índice   (02_restricciones.sql)
--    v_                   vista                  (03_vistas.sql)
--    fn_ sp_              función / procedimiento(04_funciones_y_procedimientos.sql)
--    trg_<tabla>_<bi|bu|bd|ai|au|ad>  trigger    (05_triggers.sql)
--    rol_                 rol de MySQL           (06_roles_y_permisos.sql)
--    ev_                  evento programado      (07_eventos.sql)
--  Valores tipo lista (estados, tipos) se guardan como VARCHAR y se
--  validan con CHECK: cambiar la lista es cambiar un CHECK, no un ENUM.
-- =====================================================================

DROP DATABASE IF EXISTS obracontrol;
CREATE DATABASE obracontrol CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE obracontrol;


-- =====================================================================
-- 0. CONFIGURACIÓN DEL SISTEMA
--    Valores que antes estaban fijos dentro del código (plazos, número
--    de versiones...). Se cambian con un UPDATE, sin tocar triggers.
-- =====================================================================

CREATE TABLE t_parametro (
    codigo               VARCHAR(40)  NOT NULL,
    valor                VARCHAR(100) NOT NULL,
    tipo_dato            VARCHAR(10)  NOT NULL DEFAULT 'ENTERO',
    descripcion          VARCHAR(200) NULL,
    fecha_actualizacion  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                      ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT pk_parametro PRIMARY KEY (codigo)
) ENGINE = InnoDB;

-- Registro de cada ejecución de los procesos automáticos (eventos)
CREATE TABLE t_bitacora_proceso (
    id_bitacora      BIGINT       NOT NULL AUTO_INCREMENT,
    proceso          VARCHAR(60)  NOT NULL,
    fecha_inicio     DATETIME     NOT NULL,
    fecha_fin        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    filas_afectadas  INT          NOT NULL DEFAULT 0,
    resultado        VARCHAR(10)  NOT NULL,
    mensaje          VARCHAR(500) NULL,
    CONSTRAINT pk_bitacora_proceso PRIMARY KEY (id_bitacora)
) ENGINE = InnoDB;


-- =====================================================================
-- 1. USUARIOS Y ROLES
-- =====================================================================

CREATE TABLE t_rol (
    id_rol       INT          NOT NULL AUTO_INCREMENT,
    nombre_rol   VARCHAR(50)  NOT NULL,
    descripcion  VARCHAR(150) NULL,
    CONSTRAINT pk_rol PRIMARY KEY (id_rol)
) ENGINE = InnoDB;

CREATE TABLE t_usuario (
    id_usuario                INT          NOT NULL AUTO_INCREMENT,
    correo                    VARCHAR(100) NOT NULL,
    password_hash             VARCHAR(255) NOT NULL,
    id_rol                    INT          NOT NULL,
    acepta_tratamiento_datos  BOOLEAN      NOT NULL DEFAULT FALSE,
    fecha_aceptacion_datos    DATETIME     NULL,
    version_politica          VARCHAR(10)  NULL,
    debe_cambiar_password     BOOLEAN      NOT NULL DEFAULT FALSE,
    estado                    VARCHAR(15)  NOT NULL DEFAULT 'ACTIVO',
    fecha_registro            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_usuario PRIMARY KEY (id_usuario)
) ENGINE = InnoDB;


-- =====================================================================
-- 2. PERFILES: ENTIDAD, CLIENTE, TRABAJADOR
-- =====================================================================

CREATE TABLE t_entidad (
    id_entidad             INT          NOT NULL AUTO_INCREMENT,
    id_usuario_admin       INT          NOT NULL,
    razon_social           VARCHAR(120) NOT NULL,
    nit                    VARCHAR(20)  NULL,
    certificado_url        VARCHAR(255) NULL,
    estado_verificacion    VARCHAR(15)  NOT NULL DEFAULT 'BORRADOR',
    motivo_rechazo         VARCHAR(300) NULL,
    calificacion_promedio  DECIMAL(2,1) NULL,
    descripcion            VARCHAR(500) NULL,
    telefono_contacto      VARCHAR(15)  NULL,
    CONSTRAINT pk_entidad PRIMARY KEY (id_entidad)
) ENGINE = InnoDB;

CREATE TABLE t_cliente (
    id_cliente           INT          NOT NULL AUTO_INCREMENT,
    id_usuario           INT          NOT NULL,
    tipo_persona         VARCHAR(10)  NOT NULL,
    nombre_razon_social  VARCHAR(100) NOT NULL,
    documento            VARCHAR(20)  NOT NULL,
    telefono             VARCHAR(15)  NOT NULL,
    CONSTRAINT pk_cliente PRIMARY KEY (id_cliente)
) ENGINE = InnoDB;

CREATE TABLE t_trabajador (
    id_trabajador  INT          NOT NULL AUTO_INCREMENT,
    id_usuario     INT          NOT NULL,
    id_entidad     INT          NOT NULL,
    nombre         VARCHAR(80)  NOT NULL,
    foto_url       VARCHAR(255) NOT NULL,
    es_lider       BOOLEAN      NOT NULL DEFAULT FALSE,
    estado         VARCHAR(10)  NOT NULL DEFAULT 'ACTIVO',
    CONSTRAINT pk_trabajador PRIMARY KEY (id_trabajador)
) ENGINE = InnoDB;


-- =====================================================================
-- 3. CATÁLOGOS
-- =====================================================================

-- Tipos de archivo y su tamaño máximo (lo usan evidencias y adjuntos)
CREATE TABLE t_tipo_evidencia (
    codigo         VARCHAR(20)  NOT NULL,
    descripcion    VARCHAR(100) NULL,
    tamano_max_mb  DECIMAL(6,2) NOT NULL,
    CONSTRAINT pk_tipo_evidencia PRIMARY KEY (codigo)
) ENGINE = InnoDB;

CREATE TABLE t_tipo_novedad (
    codigo             VARCHAR(30)  NOT NULL,
    descripcion        VARCHAR(150) NULL,
    permite_extension  BOOLEAN      NOT NULL DEFAULT FALSE,
    requiere_adjunto   BOOLEAN      NOT NULL DEFAULT FALSE,
    es_interna         BOOLEAN      NOT NULL DEFAULT FALSE,
    autor_permitido    VARCHAR(10)  NOT NULL DEFAULT 'LIDER',
    CONSTRAINT pk_tipo_novedad PRIMARY KEY (codigo)
) ENGINE = InnoDB;

CREATE TABLE t_material (
    id_material    INT          NOT NULL AUTO_INCREMENT,
    nombre         VARCHAR(150) NOT NULL,
    tipo           VARCHAR(15)  NOT NULL,
    unidad_medida  VARCHAR(20)  NOT NULL,
    estado         VARCHAR(10)  NOT NULL DEFAULT 'ACTIVO',
    CONSTRAINT pk_material PRIMARY KEY (id_material)
) ENGINE = InnoDB;


-- =====================================================================
-- 4. SOLICITUDES
-- =====================================================================

CREATE TABLE t_solicitud (
    id_solicitud          INT           NOT NULL AUTO_INCREMENT,
    id_cliente            INT           NOT NULL,
    tipo_obra             VARCHAR(150)  NOT NULL,
    descripcion           VARCHAR(1000) NOT NULL,
    presupuesto_estimado  DECIMAL(12,2) NOT NULL,
    direccion_obra        VARCHAR(200)  NOT NULL,
    fecha_creacion        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_solicitud PRIMARY KEY (id_solicitud)
) ENGINE = InnoDB;

CREATE TABLE t_adjunto_solicitud (
    id_adjunto    INT          NOT NULL AUTO_INCREMENT,
    id_solicitud  INT          NOT NULL,
    tipo_archivo  VARCHAR(20)  NOT NULL,
    url_archivo   VARCHAR(255) NOT NULL,
    tamano_mb     DECIMAL(6,2) NOT NULL,
    fecha_carga   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_adjunto_solicitud PRIMARY KEY (id_adjunto)
) ENGINE = InnoDB;

-- Una solicitud enviada a una entidad (relación N:M solicitud-entidad)
-- fecha_limite_respuesta la calcula el trigger con t_parametro
CREATE TABLE t_solicitud_entidad (
    id_solicitud_entidad    INT          NOT NULL AUTO_INCREMENT,
    id_solicitud            INT          NOT NULL,
    id_entidad              INT          NOT NULL,
    estado                  VARCHAR(15)  NOT NULL DEFAULT 'PENDIENTE',
    fecha_envio             DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_limite_respuesta  DATETIME     NULL,
    motivo_rechazo          VARCHAR(300) NULL,
    CONSTRAINT pk_solicitud_entidad PRIMARY KEY (id_solicitud_entidad)
) ENGINE = InnoDB;


-- =====================================================================
-- 5. COTIZACIONES
-- =====================================================================

CREATE TABLE t_cotizacion (
    id_cotizacion         INT           NOT NULL AUTO_INCREMENT,
    id_solicitud_entidad  INT           NOT NULL,
    version               INT           NOT NULL DEFAULT 1,
    monto_total           DECIMAL(12,2) NOT NULL DEFAULT 0,
    plazo_estimado        INT           NOT NULL,
    tipo_plazo            VARCHAR(10)   NOT NULL,
    estado                VARCHAR(15)   NOT NULL DEFAULT 'PENDIENTE',
    motivo_rechazo        VARCHAR(300)  NULL,
    fecha_envio           DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- 1 si está PENDIENTE, NULL si no: permite un UNIQUE "solo una
    -- pendiente" (MySQL no tiene índices únicos parciales)
    flag_pendiente        TINYINT GENERATED ALWAYS AS
                              (CASE WHEN estado = 'PENDIENTE' THEN 1 END) STORED,
    CONSTRAINT pk_cotizacion PRIMARY KEY (id_cotizacion)
) ENGINE = InnoDB;

CREATE TABLE t_item_cotizacion (
    id_item         INT           NOT NULL AUTO_INCREMENT,
    id_cotizacion   INT           NOT NULL,
    id_material     INT           NOT NULL,
    detalle         VARCHAR(200)  NULL,
    cantidad        DECIMAL(10,2) NOT NULL,
    valor_unitario  DECIMAL(12,2) NOT NULL,
    subtotal        DECIMAL(14,2) GENERATED ALWAYS AS (cantidad * valor_unitario) STORED,
    CONSTRAINT pk_item_cotizacion PRIMARY KEY (id_item)
) ENGINE = InnoDB;


-- =====================================================================
-- 6. OBRA Y CRONOGRAMA
-- =====================================================================

CREATE TABLE t_obra (
    id_obra             INT          NOT NULL AUTO_INCREMENT,
    id_cotizacion       INT          NOT NULL,
    id_lider            INT          NOT NULL,
    fecha_inicio        DATE         NOT NULL,
    fecha_fin_estimada  DATE         NOT NULL,
    porcentaje_avance   DECIMAL(5,2) NOT NULL DEFAULT 0,
    estado              VARCHAR(20)  NOT NULL DEFAULT 'EN_EJECUCION',
    CONSTRAINT pk_obra PRIMARY KEY (id_obra)
) ENGINE = InnoDB;

CREATE TABLE t_cronograma (
    id_cronograma      INT         NOT NULL AUTO_INCREMENT,
    id_obra            INT         NOT NULL,
    version            INT         NOT NULL DEFAULT 1,
    estado             VARCHAR(12) NOT NULL DEFAULT 'BORRADOR',
    fecha_publicacion  DATETIME    NULL,
    flag_publicado     TINYINT GENERATED ALWAYS AS
                           (CASE WHEN estado = 'PUBLICADO' THEN 1 END) STORED,
    flag_borrador      TINYINT GENERATED ALWAYS AS
                           (CASE WHEN estado = 'BORRADOR' THEN 1 END) STORED,
    CONSTRAINT pk_cronograma PRIMARY KEY (id_cronograma)
) ENGINE = InnoDB;

CREATE TABLE t_actividad (
    id_actividad   INT          NOT NULL AUTO_INCREMENT,
    id_cronograma  INT          NOT NULL,
    nombre         VARCHAR(100) NOT NULL,
    descripcion    VARCHAR(300) NULL,
    fecha_inicio   DATE         NOT NULL,
    fecha_fin      DATE         NOT NULL,
    estado         VARCHAR(12)  NOT NULL DEFAULT 'PENDIENTE',
    CONSTRAINT pk_actividad PRIMARY KEY (id_actividad)
) ENGINE = InnoDB;

CREATE TABLE t_actividad_trabajador (
    id_actividad_trabajador  INT         NOT NULL AUTO_INCREMENT,
    id_actividad             INT         NOT NULL,
    id_trabajador            INT         NOT NULL,
    rol_en_actividad         VARCHAR(12) NOT NULL DEFAULT 'APOYO',
    fecha_asignacion         DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    flag_responsable         TINYINT GENERATED ALWAYS AS
                                 (CASE WHEN rol_en_actividad = 'RESPONSABLE' THEN 1 END) STORED,
    CONSTRAINT pk_actividad_trabajador PRIMARY KEY (id_actividad_trabajador)
) ENGINE = InnoDB;


-- =====================================================================
-- 7. AVANCES Y EVIDENCIAS
-- =====================================================================

CREATE TABLE t_avance_obra (
    id_avance              INT          NOT NULL AUTO_INCREMENT,
    id_obra                INT          NOT NULL,
    id_actividad           INT          NOT NULL,
    numero_avance          INT          NOT NULL DEFAULT 1,
    titulo                 VARCHAR(100) NOT NULL,
    descripcion            VARCHAR(500) NULL,
    fecha_avance           DATE         NOT NULL DEFAULT (CURRENT_DATE),
    porcentaje_registrado  DECIMAL(5,2) NULL,
    notificado             BOOLEAN      NOT NULL DEFAULT FALSE,
    fecha_notificacion     DATETIME     NULL,
    CONSTRAINT pk_avance_obra PRIMARY KEY (id_avance)
) ENGINE = InnoDB;

CREATE TABLE t_evidencia (
    id_evidencia    INT          NOT NULL AUTO_INCREMENT,
    id_avance       INT          NOT NULL,
    tipo_evidencia  VARCHAR(20)  NOT NULL,
    url_archivo     VARCHAR(255) NOT NULL,
    tamano_mb       DECIMAL(6,2) NOT NULL,
    fecha_carga     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_evidencia PRIMARY KEY (id_evidencia)
) ENGINE = InnoDB;


-- =====================================================================
-- 8. NOVEDADES
-- =====================================================================

CREATE TABLE t_novedad (
    id_novedad           INT          NOT NULL AUTO_INCREMENT,
    id_obra              INT          NOT NULL,
    tipo_novedad         VARCHAR(30)  NOT NULL,
    id_usuario           INT          NOT NULL,
    descripcion          VARCHAR(500) NOT NULL,
    fecha_novedad        DATE         NOT NULL DEFAULT (CURRENT_DATE),
    dias_solicitados     INT          NULL,
    visible_cliente      BOOLEAN      NOT NULL DEFAULT TRUE,
    decision_entidad     VARCHAR(10)  NULL,
    observacion_entidad  VARCHAR(300) NULL,
    decision_cliente     VARCHAR(10)  NULL,
    observacion_cliente  VARCHAR(300) NULL,
    estado               VARCHAR(10)  NOT NULL DEFAULT 'ABIERTA',
    observacion_cierre   VARCHAR(300) NULL,
    fecha_resolucion     DATETIME     NULL,
    CONSTRAINT pk_novedad PRIMARY KEY (id_novedad)
) ENGINE = InnoDB;

CREATE TABLE t_adjunto_novedad (
    id_adjunto    INT          NOT NULL AUTO_INCREMENT,
    id_novedad    INT          NOT NULL,
    tipo_archivo  VARCHAR(20)  NOT NULL,
    url_archivo   VARCHAR(255) NOT NULL,
    tamano_mb     DECIMAL(6,2) NOT NULL,
    fecha_carga   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_adjunto_novedad PRIMARY KEY (id_adjunto)
) ENGINE = InnoDB;


-- =====================================================================
-- 9. CALIFICACIÓN
-- =====================================================================

CREATE TABLE t_resena (
    id_resena               INT          NOT NULL AUTO_INCREMENT,
    id_obra                 INT          NOT NULL,
    calificacion_estrellas  INT          NOT NULL,
    comentario              VARCHAR(300) NULL,
    fecha                   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_resena PRIMARY KEY (id_resena)
) ENGINE = InnoDB;

-- =====================================================================
-- FIN 01_tablas.sql   (24 tablas)
-- =====================================================================