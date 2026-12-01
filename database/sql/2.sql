-- =====================================================================
--  OBRA CONTROL — 04 FUNCIONES Y PROCEDIMIENTOS
--  Requiere: 01, 02, 03
-- ---------------------------------------------------------------------
--  Se ejecuta ANTES de los triggers porque varios triggers los llaman.
--  Cada objeto se borra y se vuelve a crear: este archivo se puede
--  ejecutar de nuevo cuando se cambie cualquier procedimiento.
--
--  Contenido
--    A. Funciones de apoyo        fn_parametro_entero
--    B. Validaciones compartidas  (las usan los triggers)
--    C. Bitácora                  sp_registrar_bitacora
--    D. Procesos de negocio       aceptar cotización, cronogramas
--    E. Procesos automáticos      (los llaman los eventos de 07_eventos.sql)
-- =====================================================================

USE obracontrol;

DROP FUNCTION  IF EXISTS fn_parametro_entero;
DROP PROCEDURE IF EXISTS sp_validar_tamano;
DROP PROCEDURE IF EXISTS sp_validar_fechas_actividad;
DROP PROCEDURE IF EXISTS sp_validar_trabajador_actividad;
DROP PROCEDURE IF EXISTS sp_validar_lider;
DROP PROCEDURE IF EXISTS sp_registrar_bitacora;
DROP PROCEDURE IF EXISTS sp_aceptar_cotizacion;
DROP PROCEDURE IF EXISTS sp_publicar_cronograma;
DROP PROCEDURE IF EXISTS sp_nueva_version_cronograma;
DROP PROCEDURE IF EXISTS sp_expirar_solicitudes;
DROP PROCEDURE IF EXISTS sp_actualizar_avance_obras;
DROP PROCEDURE IF EXISTS sp_publicar_avances;
DROP PROCEDURE IF EXISTS sp_limpiar_bitacora;

DELIMITER //

-- =====================================================================
-- A. FUNCIONES DE APOYO
-- =====================================================================

-- Lee un parámetro numérico de t_parametro. Si no existe, detiene la
-- operación con un mensaje claro (así nunca se usa un valor vacío).
CREATE FUNCTION fn_parametro_entero(p_codigo VARCHAR(40))
RETURNS INT
READS SQL DATA
BEGIN
    DECLARE v_valor VARCHAR(100) DEFAULT NULL;
    DECLARE v_msg   VARCHAR(128);
    SELECT valor INTO v_valor FROM t_parametro WHERE codigo = p_codigo;
    IF v_valor IS NULL THEN
        SET v_msg = CONCAT('Falta el parámetro ', p_codigo, ' en t_parametro');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
    RETURN CAST(v_valor AS SIGNED);
END//


-- =====================================================================
-- B. VALIDACIONES COMPARTIDAS
-- =====================================================================

-- Tamaño máximo de un archivo según su tipo (t_tipo_evidencia)
CREATE PROCEDURE sp_validar_tamano(IN p_tipo VARCHAR(20), IN p_mb DECIMAL(6,2))
BEGIN
    DECLARE v_max DECIMAL(6,2) DEFAULT NULL;
    DECLARE v_msg VARCHAR(128);
    SET v_max = (SELECT tamano_max_mb FROM t_tipo_evidencia WHERE codigo = p_tipo);
    IF v_max IS NULL THEN
        SET v_msg = CONCAT('El tipo de archivo ', p_tipo, ' no existe');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
    IF p_mb > v_max THEN
        SET v_msg = CONCAT('El archivo pesa ', p_mb, ' MB y el máximo para ', p_tipo,
                           ' es ', v_max, ' MB');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
END//

-- Las fechas de una actividad deben quedar dentro del periodo de la obra
CREATE PROCEDURE sp_validar_fechas_actividad(IN p_id_cronograma INT,
                                             IN p_inicio DATE, IN p_fin DATE)
BEGIN
    DECLARE v_ini DATE;
    DECLARE v_fin DATE;
    DECLARE v_msg VARCHAR(128);
    SELECT o.fecha_inicio, o.fecha_fin_estimada INTO v_ini, v_fin
      FROM t_cronograma cr JOIN t_obra o ON o.id_obra = cr.id_obra
     WHERE cr.id_cronograma = p_id_cronograma;
    IF p_inicio < v_ini OR p_fin > v_fin THEN
        SET v_msg = CONCAT('La actividad debe estar entre ', v_ini, ' y ', v_fin);
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;
END//

-- El trabajador debe estar ACTIVO y ser de la entidad que ejecuta la obra
CREATE PROCEDURE sp_validar_trabajador_actividad(IN p_id_actividad INT,
                                                 IN p_id_trabajador INT)
BEGIN
    DECLARE v_entidad INT;
    SET v_entidad = (
        SELECT se.id_entidad
          FROM t_actividad a
          JOIN t_cronograma cr        ON cr.id_cronograma = a.id_cronograma
          JOIN t_obra o               ON o.id_obra = cr.id_obra
          JOIN t_cotizacion c         ON c.id_cotizacion = o.id_cotizacion
          JOIN t_solicitud_entidad se ON se.id_solicitud_entidad = c.id_solicitud_entidad
         WHERE a.id_actividad = p_id_actividad);
    IF NOT EXISTS (SELECT 1 FROM t_trabajador
                    WHERE id_trabajador = p_id_trabajador
                      AND id_entidad = v_entidad AND estado = 'ACTIVO') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El trabajador debe estar ACTIVO y pertenecer a la entidad de la obra';
    END IF;
END//

-- Líder de obra: cotización ACEPTADA y trabajador ACTIVO, líder y de esa entidad
CREATE PROCEDURE sp_validar_lider(IN p_id_cotizacion INT, IN p_id_lider INT)
BEGIN
    DECLARE v_entidad INT;
    SET v_entidad = (
        SELECT se.id_entidad
          FROM t_cotizacion c
          JOIN t_solicitud_entidad se ON se.id_solicitud_entidad = c.id_solicitud_entidad
         WHERE c.id_cotizacion = p_id_cotizacion AND c.estado = 'ACEPTADA');
    IF v_entidad IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La obra solo se crea desde una cotización ACEPTADA';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM t_trabajador
                    WHERE id_trabajador = p_id_lider AND id_entidad = v_entidad
                      AND estado = 'ACTIVO' AND es_lider = TRUE) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El líder debe ser un trabajador ACTIVO de la entidad, con es_lider = TRUE';
    END IF;
END//


-- =====================================================================
-- C. BITÁCORA DE PROCESOS
-- =====================================================================
CREATE PROCEDURE sp_registrar_bitacora(IN p_proceso VARCHAR(60), IN p_inicio DATETIME,
                                       IN p_filas INT, IN p_resultado VARCHAR(10),
                                       IN p_mensaje VARCHAR(500))
BEGIN
    INSERT INTO t_bitacora_proceso (proceso, fecha_inicio, fecha_fin,
                                    filas_afectadas, resultado, mensaje)
    VALUES (p_proceso, p_inicio, GREATEST(NOW(), p_inicio),
            COALESCE(p_filas, 0), p_resultado, p_mensaje);
END//


-- =====================================================================
-- D. PROCESOS DE NEGOCIO (los llama el backend con CALL)
-- =====================================================================

-- ---------------------------------------------------------------------
-- D.1 Aceptar una cotización
--   · bloquea la solicitud para que dos aceptaciones no se crucen
--   · solo una cotización ACEPTADA por solicitud
--   · cancela lo que seguía abierto con las demás entidades
--   Uso:  CALL sp_aceptar_cotizacion(15);
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_aceptar_cotizacion(IN p_id_cotizacion INT)
BEGIN
    DECLARE v_se        INT DEFAULT NULL;
    DECLARE v_solicitud INT DEFAULT NULL;
    DECLARE v_bloqueo   INT;
    DECLARE v_msg       VARCHAR(128);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        SET @oc_aceptando = NULL;
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT c.id_solicitud_entidad, se.id_solicitud INTO v_se, v_solicitud
      FROM t_cotizacion c
      JOIN t_solicitud_entidad se ON se.id_solicitud_entidad = c.id_solicitud_entidad
     WHERE c.id_cotizacion = p_id_cotizacion;
    IF v_se IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cotización no existe';
    END IF;

    SELECT id_solicitud INTO v_bloqueo FROM t_solicitud
     WHERE id_solicitud = v_solicitud FOR UPDATE;

    IF EXISTS (SELECT 1 FROM t_cotizacion c
                 JOIN t_solicitud_entidad se ON se.id_solicitud_entidad = c.id_solicitud_entidad
                WHERE se.id_solicitud = v_solicitud AND c.estado = 'ACEPTADA') THEN
        SET v_msg = CONCAT('La solicitud ', v_solicitud, ' ya tiene una cotización aceptada');
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_msg;
    END IF;

    SET @oc_aceptando = p_id_cotizacion;      -- autoriza el cambio en trg_cotizacion_bu
    UPDATE t_cotizacion SET estado = 'ACEPTADA' WHERE id_cotizacion = p_id_cotizacion;
    SET @oc_aceptando = NULL;

    UPDATE t_cotizacion c
      JOIN t_solicitud_entidad se ON se.id_solicitud_entidad = c.id_solicitud_entidad
       SET c.estado = 'CANCELADA'
     WHERE se.id_solicitud = v_solicitud
       AND c.id_solicitud_entidad <> v_se
       AND c.estado IN ('PENDIENTE', 'RECHAZADA');

    UPDATE t_solicitud_entidad SET estado = 'CANCELADA'
     WHERE id_solicitud = v_solicitud
       AND id_solicitud_entidad <> v_se
       AND estado IN ('PENDIENTE', 'APROBADA');

    COMMIT;
END//

-- ---------------------------------------------------------------------
-- D.2 Publicar un cronograma
--   Exige actividades y un RESPONSABLE en cada una. El vigente pasa a
--   REEMPLAZADO antes de publicar el nuevo.
--   Uso:  CALL sp_publicar_cronograma(4);
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_publicar_cronograma(IN p_id_cronograma INT)
BEGIN
    DECLARE v_obra   INT DEFAULT NULL;
    DECLARE v_estado VARCHAR(12) DEFAULT NULL;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    START TRANSACTION;

    SELECT id_obra, estado INTO v_obra, v_estado
      FROM t_cronograma WHERE id_cronograma = p_id_cronograma FOR UPDATE;

    IF v_estado IS NULL OR v_estado <> 'BORRADOR' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se publica un cronograma en BORRADOR';
    END IF;
    IF NOT EXISTS (SELECT 1 FROM t_actividad WHERE id_cronograma = p_id_cronograma) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El cronograma no tiene actividades';
    END IF;
    IF EXISTS (SELECT 1 FROM t_actividad a
                WHERE a.id_cronograma = p_id_cronograma
                  AND NOT EXISTS (SELECT 1 FROM t_actividad_trabajador atr
                                   WHERE atr.id_actividad = a.id_actividad
                                     AND atr.rol_en_actividad = 'RESPONSABLE')) THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Hay actividades sin trabajador RESPONSABLE';
    END IF;

    UPDATE t_cronograma SET estado = 'REEMPLAZADO'
     WHERE id_obra = v_obra AND estado = 'PUBLICADO';

    UPDATE t_cronograma SET estado = 'PUBLICADO', fecha_publicacion = CURRENT_TIMESTAMP
     WHERE id_cronograma = p_id_cronograma;

    COMMIT;
END//

-- ---------------------------------------------------------------------
-- D.3 Nueva versión del cronograma
--   Copia actividades y asignaciones del PUBLICADO a un BORRADOR nuevo.
--   Los avances no se copian: quedan en la versión anterior.
--   Uso:  CALL sp_nueva_version_cronograma(7, @nuevo);  SELECT @nuevo;
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_nueva_version_cronograma(IN p_id_obra INT, OUT p_id_nuevo INT)
BEGIN
    DECLARE v_vigente   INT DEFAULT NULL;
    DECLARE v_act       INT;
    DECLARE v_nueva_act INT;
    DECLARE v_fin       BOOLEAN DEFAULT FALSE;
    DECLARE cur_act CURSOR FOR
        SELECT id_actividad FROM t_actividad WHERE id_cronograma = v_vigente
         ORDER BY id_actividad;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_fin = TRUE;
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    SET v_vigente = (SELECT id_cronograma FROM t_cronograma
                      WHERE id_obra = p_id_obra AND estado = 'PUBLICADO');
    IF v_vigente IS NULL THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La obra no tiene cronograma PUBLICADO para copiar';
    END IF;

    START TRANSACTION;

    INSERT INTO t_cronograma (id_obra) VALUES (p_id_obra);
    SET p_id_nuevo = LAST_INSERT_ID();

    OPEN cur_act;
    copiar: LOOP
        FETCH cur_act INTO v_act;
        IF v_fin THEN
            LEAVE copiar;
        END IF;

        INSERT INTO t_actividad (id_cronograma, nombre, descripcion, fecha_inicio, fecha_fin, estado)
        SELECT p_id_nuevo, nombre, descripcion, fecha_inicio, fecha_fin, estado
          FROM t_actividad WHERE id_actividad = v_act;
        SET v_nueva_act = LAST_INSERT_ID();

        INSERT INTO t_actividad_trabajador (id_actividad, id_trabajador, rol_en_actividad)
        SELECT v_nueva_act, id_trabajador, rol_en_actividad
          FROM t_actividad_trabajador WHERE id_actividad = v_act;
    END LOOP;
    CLOSE cur_act;

    COMMIT;
END//


-- =====================================================================
-- E. PROCESOS AUTOMÁTICOS
--    Cada evento llama a UNO de estos procedimientos. Se pueden probar a
--    mano con CALL y cada ejecución queda en t_bitacora_proceso.
-- =====================================================================

-- ---------------------------------------------------------------------
-- E.1 Expirar solicitudes vencidas
--   Solicitudes a entidad PENDIENTE/APROBADA cuyo plazo pasó y que no
--   terminaron en acuerdo: pasan a EXPIRADA y sus cotizaciones
--   PENDIENTE se cancelan.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_expirar_solicitudes()
BEGIN
    DECLARE v_inicio DATETIME DEFAULT NOW();
    DECLARE v_filas  INT DEFAULT 0;
    DECLARE v_msg    VARCHAR(500);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 v_msg = MESSAGE_TEXT;
        ROLLBACK;
        DROP TEMPORARY TABLE IF EXISTS tmp_vencidas;
        CALL sp_registrar_bitacora('EXPIRAR_SOLICITUDES', v_inicio, 0, 'ERROR', v_msg);
        RESIGNAL;
    END;

    START TRANSACTION;

    -- tabla temporal: MySQL no deja actualizar una tabla filtrando con
    -- una subconsulta sobre esa misma tabla
    DROP TEMPORARY TABLE IF EXISTS tmp_vencidas;
    CREATE TEMPORARY TABLE tmp_vencidas AS
    SELECT se.id_solicitud_entidad
      FROM t_solicitud_entidad se
     WHERE se.estado IN ('PENDIENTE', 'APROBADA')
       AND se.fecha_limite_respuesta < NOW()
       AND NOT EXISTS (SELECT 1 FROM t_cotizacion c
                        WHERE c.id_solicitud_entidad = se.id_solicitud_entidad
                          AND c.estado IN ('ACEPTADA', 'SIN_ACUERDO'));

    UPDATE t_cotizacion SET estado = 'CANCELADA'
     WHERE estado = 'PENDIENTE'
       AND id_solicitud_entidad IN (SELECT id_solicitud_entidad FROM tmp_vencidas);

    UPDATE t_solicitud_entidad SET estado = 'EXPIRADA'
     WHERE id_solicitud_entidad IN (SELECT id_solicitud_entidad FROM tmp_vencidas);
    SET v_filas = ROW_COUNT();

    DROP TEMPORARY TABLE tmp_vencidas;
    COMMIT;

    CALL sp_registrar_bitacora('EXPIRAR_SOLICITUDES', v_inicio, v_filas, 'OK',
                               CONCAT(v_filas, ' solicitud(es) expirada(s)'));
END//

-- ---------------------------------------------------------------------
-- E.2 Recalcular el porcentaje de avance de las obras EN_EJECUCION
--   % = días de actividades COMPLETADAS / días totales del cronograma
--   PUBLICADO. Para cambiar la fórmula se edita solo este procedimiento.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_actualizar_avance_obras()
BEGIN
    DECLARE v_inicio DATETIME DEFAULT NOW();
    DECLARE v_filas  INT DEFAULT 0;
    DECLARE v_msg    VARCHAR(500);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 v_msg = MESSAGE_TEXT;
        ROLLBACK;
        CALL sp_registrar_bitacora('ACTUALIZAR_AVANCE', v_inicio, 0, 'ERROR', v_msg);
        RESIGNAL;
    END;

    START TRANSACTION;

    UPDATE t_obra o
      LEFT JOIN (
            SELECT cr.id_obra,
                   ROUND(100 * SUM(CASE WHEN a.estado = 'COMPLETADA'
                                        THEN DATEDIFF(a.fecha_fin, a.fecha_inicio) + 1
                                        ELSE 0 END)
                         / NULLIF(SUM(DATEDIFF(a.fecha_fin, a.fecha_inicio) + 1), 0), 2) AS pct
              FROM t_actividad a
              JOIN t_cronograma cr ON cr.id_cronograma = a.id_cronograma
             WHERE cr.estado = 'PUBLICADO'
             GROUP BY cr.id_obra) x ON x.id_obra = o.id_obra
       SET o.porcentaje_avance = COALESCE(x.pct, 0)
     WHERE o.estado = 'EN_EJECUCION';
    SET v_filas = ROW_COUNT();

    COMMIT;

    CALL sp_registrar_bitacora('ACTUALIZAR_AVANCE', v_inicio, v_filas, 'OK',
                               CONCAT(v_filas, ' obra(s) con porcentaje cambiado'));
END//

-- ---------------------------------------------------------------------
-- E.3 Publicar al cliente los avances registrados
--   Marca notificado = TRUE y guarda el % de la obra en ese momento.
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_publicar_avances()
BEGIN
    DECLARE v_inicio DATETIME DEFAULT NOW();
    DECLARE v_filas  INT DEFAULT 0;
    DECLARE v_msg    VARCHAR(500);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        GET DIAGNOSTICS CONDITION 1 v_msg = MESSAGE_TEXT;
        ROLLBACK;
        CALL sp_registrar_bitacora('PUBLICAR_AVANCES', v_inicio, 0, 'ERROR', v_msg);
        RESIGNAL;
    END;

    START TRANSACTION;

    UPDATE t_avance_obra a
      JOIN t_obra o ON o.id_obra = a.id_obra
       SET a.porcentaje_registrado = o.porcentaje_avance,
           a.notificado            = TRUE,
           a.fecha_notificacion    = NOW()
     WHERE a.notificado = FALSE;
    SET v_filas = ROW_COUNT();

    COMMIT;

    CALL sp_registrar_bitacora('PUBLICAR_AVANCES', v_inicio, v_filas, 'OK',
                               CONCAT(v_filas, ' avance(s) publicado(s)'));
END//

-- ---------------------------------------------------------------------
-- E.4 Borrar registros viejos de la bitácora
--   Conserva los últimos DIAS_RETENCION_BITACORA días (t_parametro).
-- ---------------------------------------------------------------------
CREATE PROCEDURE sp_limpiar_bitacora()
BEGIN
    DECLARE v_inicio DATETIME DEFAULT NOW();
    DECLARE v_dias   INT;
    DECLARE v_filas  INT DEFAULT 0;

    SET v_dias = fn_parametro_entero('DIAS_RETENCION_BITACORA');

    DELETE FROM t_bitacora_proceso
     WHERE fecha_inicio < NOW() - INTERVAL v_dias DAY;
    SET v_filas = ROW_COUNT();

    CALL sp_registrar_bitacora('LIMPIAR_BITACORA', v_inicio, v_filas, 'OK',
                               CONCAT(v_filas, ' registro(s) de más de ', v_dias, ' días borrado(s)'));
END//

DELIMITER ;

-- =====================================================================
-- FIN 04_funciones_y_procedimientos.sql
-- =====================================================================