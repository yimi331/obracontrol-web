-- =====================================================================
--  OBRA CONTROL — 03 VISTAS
--  Requiere: 01_tablas.sql, 02_restricciones.sql
-- ---------------------------------------------------------------------
--  Todas usan CREATE OR REPLACE: para cambiar una vista se edita aquí y
--  se vuelve a ejecutar este archivo (no borra datos ni permisos).
--  Si se renombra una columna de una tabla, revisar las vistas que la usan:
--      SELECT TABLE_NAME FROM information_schema.VIEW_TABLE_USAGE
--       WHERE TABLE_SCHEMA = 'obracontrol' AND TABLE_NAME = '<tabla>';
-- =====================================================================

USE obracontrol;


-- ---------------------------------------------------------------------
-- v_estado_solicitud
-- t_solicitud no guarda estado: se deduce de sus envíos y cotizaciones.
--   BORRADOR  = aún no se envió a ninguna entidad
--   ACEPTADA  = alguna cotización fue aceptada
--   ABIERTA   = alguna entidad sigue pendiente o negociando
--   CERRADA   = todas rechazaron, expiraron o terminaron sin acuerdo
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_estado_solicitud AS
SELECT s.id_solicitud,
       s.id_cliente,
       s.tipo_obra,
       s.fecha_creacion,
       CASE
         WHEN NOT EXISTS (SELECT 1 FROM t_solicitud_entidad se
                           WHERE se.id_solicitud = s.id_solicitud)
           THEN 'BORRADOR'
         WHEN EXISTS (SELECT 1 FROM t_solicitud_entidad se
                        JOIN t_cotizacion c ON c.id_solicitud_entidad = se.id_solicitud_entidad
                       WHERE se.id_solicitud = s.id_solicitud AND c.estado = 'ACEPTADA')
           THEN 'ACEPTADA'
         WHEN EXISTS (SELECT 1 FROM t_solicitud_entidad se
                       WHERE se.id_solicitud = s.id_solicitud
                         AND (se.estado = 'PENDIENTE'
                              OR (se.estado = 'APROBADA' AND NOT EXISTS (
                                    SELECT 1 FROM t_cotizacion c
                                     WHERE c.id_solicitud_entidad = se.id_solicitud_entidad
                                       AND c.estado IN ('SIN_ACUERDO', 'CANCELADA')))))
           THEN 'ABIERTA'
         ELSE 'CERRADA'
       END AS estado
  FROM t_solicitud s;


-- ---------------------------------------------------------------------
-- v_entidades_verificadas
-- Lo que un cliente puede ver de las entidades (sin datos del admin).
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_entidades_verificadas AS
SELECT e.id_entidad,
       e.razon_social,
       e.descripcion,
       e.telefono_contacto,
       e.calificacion_promedio,
       (SELECT COUNT(*) FROM t_trabajador t
         WHERE t.id_entidad = e.id_entidad AND t.estado = 'ACTIVO') AS trabajadores_activos
  FROM t_entidad e
 WHERE e.estado_verificacion = 'VERIFICADA';


-- ---------------------------------------------------------------------
-- v_resumen_obra
-- Una fila por obra con sus participantes (tablero general).
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_resumen_obra AS
SELECT o.id_obra,
       o.estado,
       o.porcentaje_avance,
       o.fecha_inicio,
       o.fecha_fin_estimada,
       s.id_solicitud,
       s.tipo_obra,
       s.direccion_obra,
       cl.id_cliente,
       cl.nombre_razon_social AS cliente,
       e.id_entidad,
       e.razon_social         AS entidad,
       t.id_trabajador        AS id_lider,
       t.nombre               AS lider,
       c.id_cotizacion,
       c.monto_total,
       (SELECT COUNT(*) FROM t_novedad n
         WHERE n.id_obra = o.id_obra AND n.estado = 'ABIERTA') AS novedades_abiertas
  FROM t_obra o
  JOIN t_cotizacion c         ON c.id_cotizacion = o.id_cotizacion
  JOIN t_solicitud_entidad se ON se.id_solicitud_entidad = c.id_solicitud_entidad
  JOIN t_solicitud s          ON s.id_solicitud = se.id_solicitud
  JOIN t_cliente cl           ON cl.id_cliente = s.id_cliente
  JOIN t_entidad e            ON e.id_entidad = se.id_entidad
  JOIN t_trabajador t         ON t.id_trabajador = o.id_lider;


-- ---------------------------------------------------------------------
-- v_insumos_obra
-- Materiales de la cotización aceptada, SIN precios (para el personal).
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_insumos_obra AS
SELECT o.id_obra,
       m.nombre AS material,
       m.tipo,
       m.unidad_medida,
       i.detalle,
       i.cantidad
  FROM t_obra o
  JOIN t_item_cotizacion i ON i.id_cotizacion = o.id_cotizacion
  JOIN t_material m        ON m.id_material = i.id_material;


-- ---------------------------------------------------------------------
-- v_actividades_trabajador
-- Actividades del cronograma vigente asignadas a cada trabajador.
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_actividades_trabajador AS
SELECT atr.id_trabajador,
       cr.id_obra,
       a.id_actividad,
       a.nombre,
       a.fecha_inicio,
       a.fecha_fin,
       a.estado,
       atr.rol_en_actividad
  FROM t_actividad_trabajador atr
  JOIN t_actividad a   ON a.id_actividad = atr.id_actividad
  JOIN t_cronograma cr ON cr.id_cronograma = a.id_cronograma
 WHERE cr.estado = 'PUBLICADO';


-- ---------------------------------------------------------------------
-- v_actividades_vencidas
-- Actividades del cronograma vigente que pasaron su fecha sin completarse.
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_actividades_vencidas AS
SELECT cr.id_obra,
       a.id_actividad,
       a.nombre,
       a.fecha_fin,
       a.estado,
       DATEDIFF(CURRENT_DATE, a.fecha_fin) AS dias_vencida
  FROM t_actividad a
  JOIN t_cronograma cr ON cr.id_cronograma = a.id_cronograma
 WHERE cr.estado = 'PUBLICADO'
   AND a.estado <> 'COMPLETADA'
   AND a.fecha_fin < CURRENT_DATE;


-- ---------------------------------------------------------------------
-- v_bitacora_procesos
-- Última ejecución de cada proceso automático (revisar los eventos).
-- ---------------------------------------------------------------------
CREATE OR REPLACE VIEW v_bitacora_procesos AS
SELECT b.proceso,
       b.fecha_inicio,
       b.fecha_fin,
       b.filas_afectadas,
       b.resultado,
       b.mensaje
  FROM t_bitacora_proceso b
 WHERE b.id_bitacora = (SELECT MAX(b2.id_bitacora) FROM t_bitacora_proceso b2
                         WHERE b2.proceso = b.proceso);

-- =====================================================================
-- FIN 03_vistas.sql   (7 vistas)
-- =====================================================================