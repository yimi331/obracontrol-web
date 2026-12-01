-- =====================================================================
--  OBRA CONTROL — 05 TRIGGERS
--  Requiere: 01, 02, 03, 04 (los triggers llaman procedimientos de 04)
-- ---------------------------------------------------------------------
--  Reglas que un CHECK no puede expresar porque miran OTRA tabla, o que
--  calculan valores automáticos (versiones, totales, fechas límite).
--
--  Cada trigger se borra antes de crearse: para cambiar uno, edítelo
--  aquí y vuelva a ejecutar este archivo completo.
--  En MySQL hay un solo trigger por tabla, momento y evento.
--
--  Notas de MySQL
--    · Un trigger no puede modificar la tabla que lo disparó (error 1442);
--      por eso aceptar una cotización es CALL sp_aceptar_cotizacion.
--    · Los borrados en cascada de las FK NO disparan triggers.
--    · Los plazos y límites se leen de t_parametro (fn_parametro_entero).
-- =====================================================================

USE obracontrol;

DROP TRIGGER IF EXISTS trg_evidencia_bi;
DROP TRIGGER IF EXISTS trg_evidencia_bu;
DROP TRIGGER IF EXISTS trg_adjunto_solicitud_bi;
DROP TRIGGER IF EXISTS trg_adjunto_solicitud_bu;
DROP TRIGGER IF EXISTS trg_adjunto_novedad_bi;
DROP TRIGGER IF EXISTS trg_adjunto_novedad_bu;
DROP TRIGGER IF EXISTS trg_usuario_bi;
DROP TRIGGER IF EXISTS trg_usuario_bu;
DROP TRIGGER IF EXISTS trg_trabajador_bi;
DROP TRIGGER IF EXISTS trg_trabajador_bu;
DROP TRIGGER IF EXISTS trg_solicitud_entidad_bi;
DROP TRIGGER IF EXISTS trg_solicitud_entidad_bu;
DROP TRIGGER IF EXISTS trg_cotizacion_bi;
DROP TRIGGER IF EXISTS trg_cotizacion_ai;
DROP TRIGGER IF EXISTS trg_cotizacion_bu;
DROP TRIGGER IF EXISTS trg_cotizacion_au;
DROP TRIGGER IF EXISTS trg_item_cotizacion_bi;
DROP TRIGGER IF EXISTS trg_item_cotizacion_bu;
DROP TRIGGER IF EXISTS trg_item_cotizacion_bd;
DROP TRIGGER IF EXISTS trg_item_cotizacion_ai;
DROP TRIGGER IF EXISTS trg_item_cotizacion_au;
DROP TRIGGER IF EXISTS trg_item_cotizacion_ad;
DROP TRIGGER IF EXISTS trg_obra_bi;
DROP TRIGGER IF EXISTS trg_obra_bu;
DROP TRIGGER IF EXISTS trg_cronograma_bi;
DROP TRIGGER IF EXISTS trg_cronograma_bu;
DROP TRIGGER IF EXISTS trg_cronograma_bd;
DROP TRIGGER IF EXISTS trg_actividad_bi;
DROP TRIGGER IF EXISTS trg_actividad_bu;
DROP TRIGGER IF EXISTS trg_actividad_bd;
DROP TRIGGER IF EXISTS trg_actividad_trabajador_bi;
DROP TRIGGER IF EXISTS trg_actividad_trabajador_bu;
DROP TRIGGER IF EXISTS trg_avance_obra_bi;
DROP TRIGGER IF EXISTS trg_avance_obra_ai;
DROP TRIGGER IF EXISTS trg_avance_obra_bu;
DROP TRIGGER IF EXISTS trg_novedad_bi;
DROP TRIGGER IF EXISTS trg_novedad_bu;
DROP TRIGGER IF EXISTS trg_novedad_au;
DROP TRIGGER IF EXISTS trg_resena_bi;
DROP TRIGGER IF EXISTS trg_resena_ai;

DELIMITER //

-- =====================================================================
-- 1. TAMAÑO DE ARCHIVOS (evidencias y adjuntos)
--    El máximo por tipo se cambia en t_tipo_evidencia.tamano_max_mb
-- =====================================================================
CREATE TRIGGER trg_evidencia_bi BEFORE INSERT ON t_evidencia FOR EACH ROW
BEGIN CALL sp_validar_tamano(NEW.tipo_evidencia, NEW.tamano_mb); END//
CREATE TRIGGER trg_evidencia_bu BEFORE UPDATE ON t_evidencia FOR EACH ROW
BEGIN CALL sp_validar_tamano(NEW.tipo_evidencia, NEW.tamano_mb); END//

CREATE TRIGGER trg_adjunto_solicitud_bi BEFORE INSERT ON t_adjunto_solicitud FOR EACH ROW
BEGIN CALL sp_validar_tamano(NEW.tipo_archivo, NEW.tamano_mb); END//
CREATE TRIGGER trg_adjunto_solicitud_bu BEFORE UPDATE ON t_adjunto_solicitud FOR EACH ROW
BEGIN CALL sp_validar_tamano(NEW.tipo_archivo, NEW.tamano_mb); END//

CREATE TRIGGER trg_adjunto_novedad_bi BEFORE INSERT ON t_adjunto_novedad FOR EACH ROW
BEGIN CALL sp_validar_tamano(NEW.tipo_archivo, NEW.tamano_mb); END//
CREATE TRIGGER trg_adjunto_novedad_bu BEFORE UPDATE ON t_adjunto_novedad FOR EACH ROW
BEGIN CALL sp_validar_tamano(NEW.tipo_archivo, NEW.tamano_mb); END//


-- =====================================================================
-- 2. t_usuario — el correo se guarda siempre en minúsculas y sin espacios
-- =====================================================================
CREATE TRIGGER trg_usuario_bi BEFORE INSERT ON t_usuario FOR EACH ROW
BEGIN
    SET NEW.correo = LOWER(TRIM(NEW.correo));
END//

CREATE TRIGGER trg_usuario_bu BEFORE UPDATE ON t_usuario FOR EACH ROW
BEGIN
    SET NEW.correo = LOWER(TRIM(NEW.correo));
END//


-- =====================================================================
-- 3. t_trabajador — solo una entidad VERIFICADA vincula trabajadores
-- =====================================================================
CREATE TRIGGER trg_trabajador_bi BEFORE INSERT ON t_trabajador FOR EACH ROW
BEGIN
    IF NOT EXISTS (SELECT 1 FROM t_entidad WHERE id_entidad = NEW.id_entidad
                      AND estado_verificacion = 'VERIFICADA') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La entidad no está VERIFICADA: no puede vincular trabajadores';
    END IF;
END//

CREATE TRIGGER trg_trabajador_bu BEFORE UPDATE ON t_trabajador FOR EACH ROW
BEGIN
    IF NEW.id_entidad <> OLD.id_entidad AND NOT EXISTS (
        SELECT 1 FROM t_entidad WHERE id_entidad = NEW.id_entidad
           AND estado_verificacion = 'VERIFICADA') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La entidad no está VERIFICADA: no puede vincular trabajadores';
    END IF;
END//


-- =====================================================================
-- 4. t_solicitud_entidad
--   BI · solo a entidades VERIFICADAS; nace PENDIENTE con fecha límite
--   BU · transiciones válidas; al aprobar se renueva el plazo
--   Plazo: t_parametro.DIAS_RESPUESTA_ENTIDAD
-- =====================================================================
CREATE TRIGGER trg_solicitud_entidad_bi BEFORE INSERT ON t_solicitud_entidad FOR EACH ROW
BEGIN
    IF NOT EXISTS (SELECT 1 FROM t_entidad WHERE id_entidad = NEW.id_entidad
                      AND estado_verificacion = 'VERIFICADA') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Solo se pueden enviar solicitudes a entidades VERIFICADAS';
    END IF;
    IF NEW.estado <> 'PENDIENTE' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Una solicitud a entidad nace en estado PENDIENTE';
    END IF;
    SET NEW.fecha_envio = NOW();
    SET NEW.fecha_limite_respuesta =
        NOW() + INTERVAL fn_parametro_entero('DIAS_RESPUESTA_ENTIDAD') DAY;
END//

CREATE TRIGGER trg_solicitud_entidad_bu BEFORE UPDATE ON t_solicitud_entidad FOR EACH ROW
BEGIN
    DECLARE v_msg VARCHAR(128);
    IF NEW.estado <> OLD.estado THEN
        IF NOT (   (OLD.estado = 'PENDIENTE' AND NEW.estado IN
                        ('APROBADA', 'RECHAZADA', 'EXPIRADA', 'CANCELADA'))
                OR (OLD.estado = 'APROBADA'  AND NEW.estado IN ('EXPIRADA', 'CANCELADA'))) THEN
            SET v_msg = CONCAT('Transición no permitida en t_solicitud_entidad: ',
                               OLD.estado, ' -> ', NEW.estado);
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
        END IF;
        IF NEW.estado = 'APROBADA' THEN
            SET NEW.fecha_limite_respuesta =
                NOW() + INTERVAL fn_parametro_entero('DIAS_RESPUESTA_ENTIDAD') DAY;
        END IF;
    END IF;
END//


-- =====================================================================
-- 5. t_cotizacion
--   BI · la solicitud a entidad debe estar APROBADA
--      · la versión anterior debe estar RECHAZADA
--      · versión automática, máximo t_parametro.MAX_VERSIONES_COTIZACION
--      · nace PENDIENTE con monto 0 (lo suman los ítems)
--   AI · renueva el plazo de respuesta
--   BU · transiciones; la última versión rechazada pasa a SIN_ACUERDO
--      · ACEPTADA solo a través de CALL sp_aceptar_cotizacion
--   AU · si el cliente rechaza (pide ajustes) se renueva el plazo
-- =====================================================================
CREATE TRIGGER trg_cotizacion_bi BEFORE INSERT ON t_cotizacion FOR EACH ROW
BEGIN
    DECLARE v_version INT DEFAULT NULL;
    DECLARE v_estado  VARCHAR(15) DEFAULT NULL;
    DECLARE v_max     INT;
    DECLARE v_msg     VARCHAR(128);

    IF NOT EXISTS (SELECT 1 FROM t_solicitud_entidad
                    WHERE id_solicitud_entidad = NEW.id_solicitud_entidad
                      AND estado = 'APROBADA') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se cotiza sobre una solicitud a entidad APROBADA';
    END IF;

    SELECT version, estado INTO v_version, v_estado
      FROM t_cotizacion
     WHERE id_solicitud_entidad = NEW.id_solicitud_entidad
     ORDER BY version DESC LIMIT 1;

    IF v_version IS NOT NULL AND v_estado <> 'RECHAZADA' THEN
        SET v_msg = CONCAT('No se puede enviar otra versión: la versión ', v_version,
                           ' está ', v_estado);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;

    SET v_max = fn_parametro_entero('MAX_VERSIONES_COTIZACION');
    IF COALESCE(v_version, 0) + 1 > v_max THEN
        SET v_msg = CONCAT('Se alcanzó el máximo de ', v_max, ' versiones de cotización');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;

    SET NEW.version     = COALESCE(v_version, 0) + 1;
    SET NEW.estado      = 'PENDIENTE';
    SET NEW.monto_total = 0;
    SET NEW.fecha_envio = NOW();
END//

CREATE TRIGGER trg_cotizacion_ai AFTER INSERT ON t_cotizacion FOR EACH ROW
BEGIN
    UPDATE t_solicitud_entidad
       SET fecha_limite_respuesta =
           NOW() + INTERVAL fn_parametro_entero('DIAS_RESPUESTA_ENTIDAD') DAY
     WHERE id_solicitud_entidad = NEW.id_solicitud_entidad;
END//

CREATE TRIGGER trg_cotizacion_bu BEFORE UPDATE ON t_cotizacion FOR EACH ROW
BEGIN
    DECLARE v_msg VARCHAR(128);
    IF NEW.estado <> OLD.estado THEN
        IF NOT (   (OLD.estado = 'PENDIENTE' AND NEW.estado IN
                        ('ACEPTADA', 'RECHAZADA', 'SIN_ACUERDO', 'CANCELADA'))
                OR (OLD.estado = 'RECHAZADA' AND NEW.estado IN ('SIN_ACUERDO', 'CANCELADA'))) THEN
            SET v_msg = CONCAT('Transición no permitida en t_cotizacion: ',
                               OLD.estado, ' -> ', NEW.estado);
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
        END IF;

        -- última versión rechazada: termina la negociación con esa entidad
        IF NEW.estado = 'RECHAZADA'
           AND NEW.version >= fn_parametro_entero('MAX_VERSIONES_COTIZACION') THEN
            SET NEW.estado = 'SIN_ACUERDO';
        END IF;

        -- aceptar cancela lo de las demás entidades (modifica esta misma
        -- tabla): en MySQL solo puede hacerlo un procedimiento
        IF NEW.estado = 'ACEPTADA' AND COALESCE(@oc_aceptando, 0) <> NEW.id_cotizacion THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'Para aceptar use CALL sp_aceptar_cotizacion(id_cotizacion)';
        END IF;
    END IF;
END//

CREATE TRIGGER trg_cotizacion_au AFTER UPDATE ON t_cotizacion FOR EACH ROW
BEGIN
    IF NEW.estado = 'RECHAZADA' AND OLD.estado <> 'RECHAZADA' THEN
        UPDATE t_solicitud_entidad
           SET fecha_limite_respuesta =
               NOW() + INTERVAL fn_parametro_entero('DIAS_RESPUESTA_ENTIDAD') DAY
         WHERE id_solicitud_entidad = NEW.id_solicitud_entidad;
    END IF;
END//


-- =====================================================================
-- 6. t_item_cotizacion
--   B* · solo se editan ítems de una cotización PENDIENTE
--      · solo materiales ACTIVOS; «Otro» exige detalle
--   A* · monto_total de la cotización = suma de subtotales
-- =====================================================================
CREATE TRIGGER trg_item_cotizacion_bi BEFORE INSERT ON t_item_cotizacion FOR EACH ROW
BEGIN
    DECLARE v_estado_mat VARCHAR(10);
    DECLARE v_nombre_mat VARCHAR(150);
    DECLARE v_msg VARCHAR(128);

    IF (SELECT estado FROM t_cotizacion WHERE id_cotizacion = NEW.id_cotizacion) <> 'PENDIENTE' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se agregan ítems a una cotización PENDIENTE';
    END IF;

    SELECT estado, nombre INTO v_estado_mat, v_nombre_mat
      FROM t_material WHERE id_material = NEW.id_material;
    IF v_estado_mat <> 'ACTIVO' THEN
        SET v_msg = CONCAT('El material «', v_nombre_mat, '» está INACTIVO');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
    IF v_nombre_mat = 'Otro' AND NEW.detalle IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El material «Otro» exige escribir el detalle';
    END IF;
END//

CREATE TRIGGER trg_item_cotizacion_bu BEFORE UPDATE ON t_item_cotizacion FOR EACH ROW
BEGIN
    DECLARE v_estado VARCHAR(15);
    DECLARE v_msg VARCHAR(128);
    SET v_estado = (SELECT estado FROM t_cotizacion WHERE id_cotizacion = OLD.id_cotizacion);
    IF v_estado <> 'PENDIENTE' OR NEW.id_cotizacion <> OLD.id_cotizacion THEN
        SET v_msg = CONCAT('La cotización ', OLD.id_cotizacion, ' está ', v_estado,
                           ' y sus ítems ya no se modifican');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
    IF (SELECT nombre FROM t_material WHERE id_material = NEW.id_material) = 'Otro'
       AND NEW.detalle IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El material «Otro» exige escribir el detalle';
    END IF;
END//

CREATE TRIGGER trg_item_cotizacion_bd BEFORE DELETE ON t_item_cotizacion FOR EACH ROW
BEGIN
    IF (SELECT estado FROM t_cotizacion WHERE id_cotizacion = OLD.id_cotizacion) <> 'PENDIENTE' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se eliminan ítems de una cotización PENDIENTE';
    END IF;
END//

CREATE TRIGGER trg_item_cotizacion_ai AFTER INSERT ON t_item_cotizacion FOR EACH ROW
BEGIN
    UPDATE t_cotizacion
       SET monto_total = (SELECT COALESCE(SUM(subtotal), 0) FROM t_item_cotizacion
                           WHERE id_cotizacion = NEW.id_cotizacion)
     WHERE id_cotizacion = NEW.id_cotizacion;
END//

CREATE TRIGGER trg_item_cotizacion_au AFTER UPDATE ON t_item_cotizacion FOR EACH ROW
BEGIN
    UPDATE t_cotizacion
       SET monto_total = (SELECT COALESCE(SUM(subtotal), 0) FROM t_item_cotizacion
                           WHERE id_cotizacion = NEW.id_cotizacion)
     WHERE id_cotizacion = NEW.id_cotizacion;
END//

CREATE TRIGGER trg_item_cotizacion_ad AFTER DELETE ON t_item_cotizacion FOR EACH ROW
BEGIN
    UPDATE t_cotizacion
       SET monto_total = (SELECT COALESCE(SUM(subtotal), 0) FROM t_item_cotizacion
                           WHERE id_cotizacion = OLD.id_cotizacion)
     WHERE id_cotizacion = OLD.id_cotizacion;
END//


-- =====================================================================
-- 7. t_obra
--   BI · solo desde una cotización ACEPTADA y con líder válido
--   BU · ciclo de vida:
--        EN_EJECUCION -> FINALIZADA_LIDER -> APROBADA_ENTIDAD
--                     -> APROBADA_CLIENTE -> CERRADA
--      · no se cierra con novedades del cliente ABIERTAS
-- =====================================================================
CREATE TRIGGER trg_obra_bi BEFORE INSERT ON t_obra FOR EACH ROW
BEGIN
    CALL sp_validar_lider(NEW.id_cotizacion, NEW.id_lider);
    SET NEW.estado            = 'EN_EJECUCION';
    SET NEW.porcentaje_avance = 0;
END//

CREATE TRIGGER trg_obra_bu BEFORE UPDATE ON t_obra FOR EACH ROW
BEGIN
    DECLARE v_msg VARCHAR(128);

    IF NEW.id_lider <> OLD.id_lider OR NEW.id_cotizacion <> OLD.id_cotizacion THEN
        CALL sp_validar_lider(NEW.id_cotizacion, NEW.id_lider);
    END IF;

    IF NEW.estado <> OLD.estado THEN
        IF NOT (   (OLD.estado = 'EN_EJECUCION'     AND NEW.estado = 'FINALIZADA_LIDER')
                OR (OLD.estado = 'FINALIZADA_LIDER' AND NEW.estado = 'APROBADA_ENTIDAD')
                OR (OLD.estado = 'APROBADA_ENTIDAD' AND NEW.estado = 'APROBADA_CLIENTE')
                OR (OLD.estado = 'APROBADA_CLIENTE' AND NEW.estado = 'CERRADA')) THEN
            SET v_msg = CONCAT('Transición no permitida en t_obra: ', OLD.estado, ' -> ', NEW.estado);
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
        END IF;

        IF NEW.estado = 'CERRADA' AND EXISTS (
            SELECT 1 FROM t_novedad n
              JOIN t_cliente cl ON cl.id_usuario = n.id_usuario
             WHERE n.id_obra = NEW.id_obra AND n.estado = 'ABIERTA') THEN
            SET v_msg = CONCAT('La obra ', NEW.id_obra,
                               ' tiene novedades del cliente ABIERTAS y no puede cerrarse');
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
        END IF;
    END IF;
END//


-- =====================================================================
-- 8. t_cronograma
--   BI · nace BORRADOR sobre una obra EN_EJECUCION; versión automática
--   BU · BORRADOR -> PUBLICADO -> REEMPLAZADO
--   BD · solo se borra un BORRADOR (sus actividades caen en cascada)
-- =====================================================================
CREATE TRIGGER trg_cronograma_bi BEFORE INSERT ON t_cronograma FOR EACH ROW
BEGIN
    IF NOT EXISTS (SELECT 1 FROM t_obra WHERE id_obra = NEW.id_obra
                      AND estado = 'EN_EJECUCION') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se arma cronograma para una obra EN_EJECUCION';
    END IF;
    SET NEW.version = (SELECT COALESCE(MAX(version), 0) + 1
                         FROM t_cronograma WHERE id_obra = NEW.id_obra);
    SET NEW.estado            = 'BORRADOR';
    SET NEW.fecha_publicacion = NULL;
END//

CREATE TRIGGER trg_cronograma_bu BEFORE UPDATE ON t_cronograma FOR EACH ROW
BEGIN
    DECLARE v_msg VARCHAR(128);
    IF NEW.estado <> OLD.estado
       AND NOT (   (OLD.estado = 'BORRADOR'  AND NEW.estado = 'PUBLICADO')
                OR (OLD.estado = 'PUBLICADO' AND NEW.estado = 'REEMPLAZADO')) THEN
        SET v_msg = CONCAT('Transición no permitida en t_cronograma: ', OLD.estado, ' -> ', NEW.estado);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
END//

CREATE TRIGGER trg_cronograma_bd BEFORE DELETE ON t_cronograma FOR EACH ROW
BEGIN
    IF OLD.estado <> 'BORRADOR' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se puede eliminar un cronograma en BORRADOR';
    END IF;
END//


-- =====================================================================
-- 9. t_actividad
--   BI · solo en un cronograma BORRADOR, dentro del periodo de la obra
--   BU · la planeación solo cambia en BORRADOR; en el PUBLICADO solo
--        cambia el estado: PENDIENTE -> EN_CURSO -> COMPLETADA
--      · COMPLETADA exige al menos un avance con evidencia
--   BD · solo en un cronograma BORRADOR
-- =====================================================================
CREATE TRIGGER trg_actividad_bi BEFORE INSERT ON t_actividad FOR EACH ROW
BEGIN
    DECLARE v_msg VARCHAR(128);
    DECLARE v_estado_cron VARCHAR(12);
    SET v_estado_cron = (SELECT estado FROM t_cronograma WHERE id_cronograma = NEW.id_cronograma);
    IF v_estado_cron <> 'BORRADOR' THEN
        SET v_msg = CONCAT('El cronograma está ', v_estado_cron,
                           ': para cambiar la planeación cree una nueva versión');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
    CALL sp_validar_fechas_actividad(NEW.id_cronograma, NEW.fecha_inicio, NEW.fecha_fin);
END//

CREATE TRIGGER trg_actividad_bu BEFORE UPDATE ON t_actividad FOR EACH ROW
BEGIN
    DECLARE v_msg VARCHAR(128);
    DECLARE v_estado_cron VARCHAR(12);
    SET v_estado_cron = (SELECT estado FROM t_cronograma WHERE id_cronograma = OLD.id_cronograma);

    IF v_estado_cron <> 'BORRADOR' AND (
           NOT (NEW.nombre <=> OLD.nombre)
        OR NOT (NEW.descripcion <=> OLD.descripcion)
        OR NEW.fecha_inicio  <> OLD.fecha_inicio
        OR NEW.fecha_fin     <> OLD.fecha_fin
        OR NEW.id_cronograma <> OLD.id_cronograma) THEN
        SET v_msg = CONCAT('El cronograma está ', v_estado_cron,
                           ': para cambiar la planeación cree una nueva versión');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;

    IF NEW.fecha_inicio <> OLD.fecha_inicio OR NEW.fecha_fin <> OLD.fecha_fin THEN
        CALL sp_validar_fechas_actividad(NEW.id_cronograma, NEW.fecha_inicio, NEW.fecha_fin);
    END IF;

    IF NEW.estado <> OLD.estado THEN
        IF NOT (   (OLD.estado = 'PENDIENTE' AND NEW.estado IN ('EN_CURSO', 'COMPLETADA'))
                OR (OLD.estado = 'EN_CURSO'  AND NEW.estado = 'COMPLETADA')) THEN
            SET v_msg = CONCAT('Transición no permitida en t_actividad: ', OLD.estado, ' -> ', NEW.estado);
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
        END IF;
        IF NEW.estado = 'COMPLETADA' AND NOT EXISTS (
            SELECT 1 FROM t_avance_obra a
              JOIN t_evidencia e ON e.id_avance = a.id_avance
             WHERE a.id_actividad = NEW.id_actividad) THEN
            SIGNAL SQLSTATE '45000'
                SET MESSAGE_TEXT = 'La actividad no puede completarse sin al menos un avance con evidencia';
        END IF;
    END IF;
END//

CREATE TRIGGER trg_actividad_bd BEFORE DELETE ON t_actividad FOR EACH ROW
BEGIN
    IF (SELECT estado FROM t_cronograma WHERE id_cronograma = OLD.id_cronograma) <> 'BORRADOR' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Solo se eliminan actividades de un cronograma en BORRADOR';
    END IF;
END//


-- =====================================================================
-- 10. t_actividad_trabajador — trabajador ACTIVO de la entidad de la obra
-- =====================================================================
CREATE TRIGGER trg_actividad_trabajador_bi BEFORE INSERT ON t_actividad_trabajador FOR EACH ROW
BEGIN
    CALL sp_validar_trabajador_actividad(NEW.id_actividad, NEW.id_trabajador);
END//

CREATE TRIGGER trg_actividad_trabajador_bu BEFORE UPDATE ON t_actividad_trabajador FOR EACH ROW
BEGIN
    IF NEW.id_trabajador <> OLD.id_trabajador OR NEW.id_actividad <> OLD.id_actividad THEN
        CALL sp_validar_trabajador_actividad(NEW.id_actividad, NEW.id_trabajador);
    END IF;
END//


-- =====================================================================
-- 11. t_avance_obra
--   BI · id_obra se toma de la actividad (o se valida que coincida)
--      · solo con cronograma PUBLICADO, obra EN_EJECUCION y actividad
--        sin completar; numero_avance consecutivo por actividad
--   AI · el primer avance pasa la actividad a EN_CURSO
--   BU · id_obra debe seguir coincidiendo con la actividad
-- =====================================================================
CREATE TRIGGER trg_avance_obra_bi BEFORE INSERT ON t_avance_obra FOR EACH ROW
BEGIN
    DECLARE v_estado_act  VARCHAR(12);
    DECLARE v_estado_cron VARCHAR(12);
    DECLARE v_estado_obra VARCHAR(20);
    DECLARE v_obra        INT;
    DECLARE v_msg         VARCHAR(128);

    SELECT a.estado, cr.estado, o.estado, o.id_obra
      INTO v_estado_act, v_estado_cron, v_estado_obra, v_obra
      FROM t_actividad a
      JOIN t_cronograma cr ON cr.id_cronograma = a.id_cronograma
      JOIN t_obra o        ON o.id_obra = cr.id_obra
     WHERE a.id_actividad = NEW.id_actividad;

    IF NEW.id_obra IS NULL OR NEW.id_obra = 0 THEN
        SET NEW.id_obra = v_obra;
    ELSEIF NEW.id_obra <> v_obra THEN
        SET v_msg = CONCAT('id_obra (', NEW.id_obra, ') no coincide con la obra de la actividad (',
                           v_obra, ')');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;

    IF v_estado_cron <> 'PUBLICADO' THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Solo se registran avances en actividades de un cronograma PUBLICADO';
    END IF;
    IF v_estado_obra <> 'EN_EJECUCION' THEN
        SET v_msg = CONCAT('La obra está ', v_estado_obra, ': no admite avances');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
    IF v_estado_act = 'COMPLETADA' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La actividad está COMPLETADA y no admite más avances';
    END IF;

    SET NEW.numero_avance = (SELECT COALESCE(MAX(numero_avance), 0) + 1
                               FROM t_avance_obra WHERE id_actividad = NEW.id_actividad);
    SET NEW.notificado = FALSE;
    SET NEW.fecha_notificacion = NULL;
END//

CREATE TRIGGER trg_avance_obra_ai AFTER INSERT ON t_avance_obra FOR EACH ROW
BEGIN
    UPDATE t_actividad SET estado = 'EN_CURSO'
     WHERE id_actividad = NEW.id_actividad AND estado = 'PENDIENTE';
END//

CREATE TRIGGER trg_avance_obra_bu BEFORE UPDATE ON t_avance_obra FOR EACH ROW
BEGIN
    IF (NEW.id_obra <> OLD.id_obra OR NEW.id_actividad <> OLD.id_actividad)
       AND NEW.id_obra <> (SELECT cr.id_obra FROM t_actividad a
                             JOIN t_cronograma cr ON cr.id_cronograma = a.id_cronograma
                            WHERE a.id_actividad = NEW.id_actividad) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'id_obra no coincide con la obra de la actividad';
    END IF;
END//


-- =====================================================================
-- 12. t_novedad
--   BI · el autor es el líder o el cliente de ESA obra
--      · el tipo debe permitir a ese autor (t_tipo_novedad.autor_permitido)
--      · extensión de plazo: solo líder, tipo que la permita, obra EN_EJECUCION
--      · se calculan visible_cliente, decisiones iniciales y estado
--   BU · una novedad resuelta no se reabre ni se vuelve a decidir
--      · el estado se resuelve solo a partir de las decisiones
--   AU · extensión aprobada por ambas partes: suma los días a la obra
-- =====================================================================
CREATE TRIGGER trg_novedad_bi BEFORE INSERT ON t_novedad FOR EACH ROW
BEGIN
    DECLARE v_permite_ext  BOOLEAN;
    DECLARE v_es_interna   BOOLEAN;
    DECLARE v_autor_perm   VARCHAR(10);
    DECLARE v_estado_obra  VARCHAR(20);
    DECLARE v_usr_lider    INT;
    DECLARE v_usr_cliente  INT;
    DECLARE v_autor        VARCHAR(10);
    DECLARE v_msg          VARCHAR(128);

    SELECT permite_extension, es_interna, autor_permitido
      INTO v_permite_ext, v_es_interna, v_autor_perm
      FROM t_tipo_novedad WHERE codigo = NEW.tipo_novedad;

    SELECT o.estado, tw.id_usuario, cl.id_usuario
      INTO v_estado_obra, v_usr_lider, v_usr_cliente
      FROM t_obra o
      JOIN t_trabajador tw        ON tw.id_trabajador = o.id_lider
      JOIN t_cotizacion c         ON c.id_cotizacion = o.id_cotizacion
      JOIN t_solicitud_entidad se ON se.id_solicitud_entidad = c.id_solicitud_entidad
      JOIN t_solicitud s          ON s.id_solicitud = se.id_solicitud
      JOIN t_cliente cl           ON cl.id_cliente = s.id_cliente
     WHERE o.id_obra = NEW.id_obra;

    SET v_autor = CASE NEW.id_usuario
                      WHEN v_usr_lider   THEN 'LIDER'
                      WHEN v_usr_cliente THEN 'CLIENTE'
                  END;
    IF v_autor IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo el líder o el cliente de la obra registran novedades';
    END IF;

    IF v_autor_perm NOT IN (v_autor, 'AMBOS') THEN
        SET v_msg = CONCAT('El tipo ', NEW.tipo_novedad, ' no lo puede registrar el ', LOWER(v_autor));
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;

    IF v_autor = 'LIDER' AND v_estado_obra NOT IN ('EN_EJECUCION', 'FINALIZADA_LIDER') THEN
        SET v_msg = CONCAT('El líder no registra novedades con la obra en ', v_estado_obra);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
    IF v_autor = 'CLIENTE' AND v_estado_obra = 'CERRADA' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El cliente no registra novedades en una obra CERRADA';
    END IF;

    IF NEW.dias_solicitados IS NOT NULL THEN
        IF NOT v_permite_ext THEN
            SET v_msg = CONCAT('El tipo ', NEW.tipo_novedad, ' no admite extensión de plazo');
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
        END IF;
        IF v_estado_obra <> 'EN_EJECUCION' THEN
            SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se pide extensión con la obra EN_EJECUCION';
        END IF;
    END IF;

    -- valores derivados (coherentes con los CHECK de la tabla)
    SET NEW.visible_cliente  = (NEW.dias_solicitados IS NOT NULL OR NOT v_es_interna);
    SET NEW.decision_entidad = CASE WHEN NEW.dias_solicitados IS NOT NULL
                                      OR NOT NEW.visible_cliente THEN 'PENDIENTE' END;
    SET NEW.decision_cliente = CASE WHEN NEW.dias_solicitados IS NOT NULL THEN 'PENDIENTE' END;
    SET NEW.estado           = 'ABIERTA';
    SET NEW.fecha_resolucion = NULL;
END//

CREATE TRIGGER trg_novedad_bu BEFORE UPDATE ON t_novedad FOR EACH ROW
BEGIN
    DECLARE v_msg VARCHAR(128);

    IF OLD.estado <> 'ABIERTA' THEN
        SET v_msg = CONCAT('La novedad ', OLD.id_novedad, ' ya está ', OLD.estado, ' y no se modifica');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;

    IF COALESCE(OLD.decision_entidad, '') IN ('APROBADA', 'RECHAZADA')
       AND NOT (NEW.decision_entidad <=> OLD.decision_entidad) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La entidad ya decidió esta novedad';
    END IF;

    IF NEW.decision_entidad = 'RECHAZADA' OR NEW.decision_cliente = 'RECHAZADA' THEN
        SET NEW.estado = 'RECHAZADA';
    ELSEIF NEW.decision_entidad = 'APROBADA'
           AND COALESCE(NEW.decision_cliente, 'APROBADA') = 'APROBADA' THEN
        SET NEW.estado = 'APROBADA';
    END IF;

    IF NEW.estado <> 'ABIERTA' THEN
        SET NEW.fecha_resolucion = NOW();
    END IF;
END//

CREATE TRIGGER trg_novedad_au AFTER UPDATE ON t_novedad FOR EACH ROW
BEGIN
    IF NEW.estado = 'APROBADA' AND OLD.estado <> 'APROBADA'
       AND NEW.dias_solicitados IS NOT NULL THEN
        UPDATE t_obra
           SET fecha_fin_estimada = fecha_fin_estimada + INTERVAL NEW.dias_solicitados DAY
         WHERE id_obra = NEW.id_obra;
    END IF;
END//


-- =====================================================================
-- 13. t_resena
--   BI · solo se califica una obra CERRADA
--   AI · recalcula el promedio de la entidad
-- =====================================================================
CREATE TRIGGER trg_resena_bi BEFORE INSERT ON t_resena FOR EACH ROW
BEGIN
    IF NOT EXISTS (SELECT 1 FROM t_obra WHERE id_obra = NEW.id_obra AND estado = 'CERRADA') THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se califica una obra CERRADA';
    END IF;
END//

CREATE TRIGGER trg_resena_ai AFTER INSERT ON t_resena FOR EACH ROW
BEGIN
    DECLARE v_entidad INT;
    SET v_entidad = (
        SELECT se.id_entidad
          FROM t_obra o
          JOIN t_cotizacion c         ON c.id_cotizacion = o.id_cotizacion
          JOIN t_solicitud_entidad se ON se.id_solicitud_entidad = c.id_solicitud_entidad
         WHERE o.id_obra = NEW.id_obra);

    UPDATE t_entidad
       SET calificacion_promedio = (
             SELECT ROUND(AVG(r.calificacion_estrellas), 1)
               FROM t_resena r
               JOIN t_obra o               ON o.id_obra = r.id_obra
               JOIN t_cotizacion c         ON c.id_cotizacion = o.id_cotizacion
               JOIN t_solicitud_entidad se ON se.id_solicitud_entidad = c.id_solicitud_entidad
              WHERE se.id_entidad = v_entidad)
     WHERE id_entidad = v_entidad;
END//

DELIMITER ;

-- =====================================================================
-- FIN 05_triggers.sql   (40 triggers)
-- =====================================================================