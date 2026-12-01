-- =====================================================================
--  OBRA CONTROL — 07 EVENTOS PROGRAMADOS
--  Requiere: 04_funciones_y_procedimientos.sql
-- ---------------------------------------------------------------------
--  Un evento por tarea, y cada evento solo llama a un procedimiento.
--  Así cada tarea se puede:
--    · cambiar de horario:  ALTER EVENT ev_x ON SCHEDULE EVERY 1 DAY
--                               STARTS TIMESTAMP(CURRENT_DATE + INTERVAL 1 DAY, '02:00:00');
--    · apagar / encender:   ALTER EVENT ev_x DISABLE;   ALTER EVENT ev_x ENABLE;
--    · probar a mano:       CALL sp_x();
--  Cada ejecución queda en t_bitacora_proceso (vista v_bitacora_procesos).
--
--  Requisitos
--    · event_scheduler = ON (en MySQL 8 viene activo por defecto).
--        Verificar:  SHOW VARIABLES LIKE 'event_scheduler';
--        Activar:    SET GLOBAL event_scheduler = ON;
--    · Los horarios usan la zona horaria del servidor MySQL. Para
--      Colombia configure el servidor en -05:00 (default-time-zone
--      en my.cnf / my.ini).
-- =====================================================================

USE obracontrol;

DROP EVENT IF EXISTS ev_expirar_solicitudes;
DROP EVENT IF EXISTS ev_actualizar_avance_obras;
DROP EVENT IF EXISTS ev_publicar_avances;
DROP EVENT IF EXISTS ev_limpiar_bitacora;


-- 1. Todos los días 00:05 — vence solicitudes sin respuesta a tiempo
CREATE EVENT ev_expirar_solicitudes
    ON SCHEDULE EVERY 1 DAY
    STARTS TIMESTAMP(CURRENT_DATE + INTERVAL 1 DAY, '00:05:00')
    ON COMPLETION PRESERVE
    ENABLE
    COMMENT 'Expira solicitudes a entidad vencidas y cancela sus cotizaciones pendientes'
    DO CALL sp_expirar_solicitudes();

-- 2. Todos los días 00:10 — recalcula el % de avance de las obras
CREATE EVENT ev_actualizar_avance_obras
    ON SCHEDULE EVERY 1 DAY
    STARTS TIMESTAMP(CURRENT_DATE + INTERVAL 1 DAY, '00:10:00')
    ON COMPLETION PRESERVE
    ENABLE
    COMMENT 'Recalcula porcentaje_avance de las obras EN_EJECUCION'
    DO CALL sp_actualizar_avance_obras();

-- 3. Todos los días 00:15 — publica al cliente los avances del día
--    (va después del 2 para guardar el porcentaje ya actualizado)
CREATE EVENT ev_publicar_avances
    ON SCHEDULE EVERY 1 DAY
    STARTS TIMESTAMP(CURRENT_DATE + INTERVAL 1 DAY, '00:15:00')
    ON COMPLETION PRESERVE
    ENABLE
    COMMENT 'Marca como notificados los avances registrados'
    DO CALL sp_publicar_avances();

-- 4. Domingos 01:00 — borra la bitácora vieja (DIAS_RETENCION_BITACORA)
CREATE EVENT ev_limpiar_bitacora
    ON SCHEDULE EVERY 1 WEEK
    STARTS TIMESTAMP(CURRENT_DATE + INTERVAL (8 - DAYOFWEEK(CURRENT_DATE)) DAY, '01:00:00')
    ON COMPLETION PRESERVE
    ENABLE
    COMMENT 'Borra registros de t_bitacora_proceso más viejos que el parámetro'
    DO CALL sp_limpiar_bitacora();


-- ---------------------------------------------------------------------
-- Consultar los eventos
-- ---------------------------------------------------------------------
-- SELECT EVENT_NAME, STATUS, INTERVAL_VALUE, INTERVAL_FIELD, STARTS, LAST_EXECUTED
--   FROM information_schema.EVENTS WHERE EVENT_SCHEMA = 'obracontrol';
-- SELECT * FROM v_bitacora_procesos;

-- =====================================================================
-- FIN 07_eventos.sql   (4 eventos)
-- =====================================================================