-- =====================================================================
--  OBRA CONTROL — 06 ROLES Y PERMISOS
--  Requiere: 01 a 05 (las vistas y procedimientos deben existir)
-- ---------------------------------------------------------------------
--  Roles de MySQL con el mínimo privilegio. Cada rol de la aplicación
--  (t_rol) tiene su rol de base de datos.
--
--  Para que sea fácil de cambiar:
--    · Los permisos comunes están en roles BASE que se heredan
--      (GRANT rol_base TO rol_x). Un catálogo nuevo se agrega una vez.
--    · El archivo borra y vuelve a crear los roles: se puede ejecutar
--      otra vez después de editar cualquier permiso.
--      (Al borrar un rol, MySQL lo quita de los usuarios que lo tenían:
--       vuelva a ejecutar también la sección 4 si creó usuarios.)
--
--  Notas
--    · Procedimientos y triggers son SQL SECURITY DEFINER: quien hace
--      CALL solo necesita EXECUTE, no permisos sobre las tablas internas.
--    · Nadie salvo rol_super_admin y rol_desarrollador ve t_usuario
--      (contiene password_hash).
-- =====================================================================

USE obracontrol;

DROP ROLE IF EXISTS
    'rol_base_catalogos', 'rol_base_seguimiento',
    'rol_cliente', 'rol_admin_entidad', 'rol_lider_obra', 'rol_trabajador',
    'rol_super_admin', 'rol_desarrollador';

CREATE ROLE
    'rol_base_catalogos',      -- lectura de catálogos y parámetros
    'rol_base_seguimiento',    -- lectura del avance de las obras
    'rol_cliente',
    'rol_admin_entidad',
    'rol_lider_obra',
    'rol_trabajador',
    'rol_super_admin',
    'rol_desarrollador';       -- todo sobre obracontrol (desarrollo / pruebas)


-- =====================================================================
-- 1. ROLES BASE (se heredan)
-- =====================================================================

-- 1.1 Catálogos: los necesita cualquier usuario de la aplicación
GRANT SELECT ON obracontrol.t_rol              TO 'rol_base_catalogos';
GRANT SELECT ON obracontrol.t_tipo_evidencia   TO 'rol_base_catalogos';
GRANT SELECT ON obracontrol.t_tipo_novedad     TO 'rol_base_catalogos';
GRANT SELECT ON obracontrol.t_material         TO 'rol_base_catalogos';
GRANT SELECT ON obracontrol.t_parametro        TO 'rol_base_catalogos';

-- 1.2 Seguimiento de obra: quienes participan en la ejecución
GRANT SELECT ON obracontrol.t_obra                   TO 'rol_base_seguimiento';
GRANT SELECT ON obracontrol.t_cronograma             TO 'rol_base_seguimiento';
GRANT SELECT ON obracontrol.t_actividad              TO 'rol_base_seguimiento';
GRANT SELECT ON obracontrol.t_actividad_trabajador   TO 'rol_base_seguimiento';
GRANT SELECT ON obracontrol.t_avance_obra            TO 'rol_base_seguimiento';
GRANT SELECT ON obracontrol.t_evidencia              TO 'rol_base_seguimiento';
GRANT SELECT ON obracontrol.v_insumos_obra           TO 'rol_base_seguimiento';
GRANT SELECT ON obracontrol.v_actividades_trabajador TO 'rol_base_seguimiento';

GRANT 'rol_base_catalogos' TO 'rol_base_seguimiento';


-- =====================================================================
-- 2. ROLES DE LA APLICACIÓN
-- =====================================================================

-- 2.1 CLIENTE: crea solicitudes, sigue su obra, registra novedades y califica
GRANT 'rol_base_seguimiento' TO 'rol_cliente';
GRANT SELECT, INSERT, UPDATE         ON obracontrol.t_cliente           TO 'rol_cliente';
GRANT SELECT, INSERT, UPDATE, DELETE ON obracontrol.t_solicitud         TO 'rol_cliente';
GRANT SELECT, INSERT, UPDATE, DELETE ON obracontrol.t_adjunto_solicitud TO 'rol_cliente';
GRANT SELECT, INSERT, UPDATE         ON obracontrol.t_solicitud_entidad TO 'rol_cliente';
GRANT SELECT, UPDATE                 ON obracontrol.t_cotizacion        TO 'rol_cliente';
GRANT SELECT                         ON obracontrol.t_item_cotizacion   TO 'rol_cliente';
GRANT SELECT, INSERT, UPDATE         ON obracontrol.t_novedad           TO 'rol_cliente';
GRANT SELECT, INSERT                 ON obracontrol.t_adjunto_novedad   TO 'rol_cliente';
GRANT SELECT, INSERT                 ON obracontrol.t_resena            TO 'rol_cliente';
GRANT SELECT ON obracontrol.v_entidades_verificadas TO 'rol_cliente';
GRANT SELECT ON obracontrol.v_estado_solicitud      TO 'rol_cliente';
GRANT SELECT ON obracontrol.v_resumen_obra          TO 'rol_cliente';
GRANT EXECUTE ON PROCEDURE obracontrol.sp_aceptar_cotizacion TO 'rol_cliente';

-- 2.2 ADMIN_ENTIDAD: su entidad, trabajadores, cotizaciones y cronograma
GRANT 'rol_base_seguimiento' TO 'rol_admin_entidad';
GRANT SELECT, UPDATE                 ON obracontrol.t_entidad              TO 'rol_admin_entidad';
GRANT SELECT, INSERT, UPDATE         ON obracontrol.t_trabajador           TO 'rol_admin_entidad';
GRANT SELECT                         ON obracontrol.t_cliente              TO 'rol_admin_entidad';
GRANT SELECT                         ON obracontrol.t_solicitud            TO 'rol_admin_entidad';
GRANT SELECT                         ON obracontrol.t_adjunto_solicitud    TO 'rol_admin_entidad';
GRANT SELECT, UPDATE                 ON obracontrol.t_solicitud_entidad    TO 'rol_admin_entidad';
GRANT SELECT, INSERT, UPDATE         ON obracontrol.t_cotizacion           TO 'rol_admin_entidad';
GRANT SELECT, INSERT, UPDATE, DELETE ON obracontrol.t_item_cotizacion      TO 'rol_admin_entidad';
GRANT SELECT, INSERT, UPDATE         ON obracontrol.t_obra                 TO 'rol_admin_entidad';
GRANT SELECT, INSERT, UPDATE, DELETE ON obracontrol.t_cronograma           TO 'rol_admin_entidad';
GRANT SELECT, INSERT, UPDATE, DELETE ON obracontrol.t_actividad            TO 'rol_admin_entidad';
GRANT SELECT, INSERT, UPDATE, DELETE ON obracontrol.t_actividad_trabajador TO 'rol_admin_entidad';
GRANT SELECT, INSERT, UPDATE         ON obracontrol.t_novedad              TO 'rol_admin_entidad';
GRANT SELECT, INSERT                 ON obracontrol.t_adjunto_novedad      TO 'rol_admin_entidad';
GRANT SELECT                         ON obracontrol.t_resena               TO 'rol_admin_entidad';
GRANT SELECT ON obracontrol.v_estado_solicitud     TO 'rol_admin_entidad';
GRANT SELECT ON obracontrol.v_resumen_obra         TO 'rol_admin_entidad';
GRANT SELECT ON obracontrol.v_actividades_vencidas TO 'rol_admin_entidad';
GRANT EXECUTE ON PROCEDURE obracontrol.sp_publicar_cronograma      TO 'rol_admin_entidad';
GRANT EXECUTE ON PROCEDURE obracontrol.sp_nueva_version_cronograma TO 'rol_admin_entidad';

-- 2.3 LIDER_OBRA: ejecuta la obra; registra avances, evidencias y novedades
GRANT 'rol_base_seguimiento' TO 'rol_lider_obra';
GRANT SELECT                         ON obracontrol.t_trabajador      TO 'rol_lider_obra';
GRANT SELECT                         ON obracontrol.t_cotizacion      TO 'rol_lider_obra';
GRANT UPDATE                         ON obracontrol.t_obra            TO 'rol_lider_obra';
GRANT UPDATE                         ON obracontrol.t_actividad       TO 'rol_lider_obra';
GRANT INSERT, UPDATE                 ON obracontrol.t_avance_obra     TO 'rol_lider_obra';
GRANT INSERT, UPDATE, DELETE         ON obracontrol.t_evidencia       TO 'rol_lider_obra';
GRANT SELECT, INSERT, UPDATE         ON obracontrol.t_novedad         TO 'rol_lider_obra';
GRANT SELECT, INSERT                 ON obracontrol.t_adjunto_novedad TO 'rol_lider_obra';
GRANT SELECT ON obracontrol.v_resumen_obra         TO 'rol_lider_obra';
GRANT SELECT ON obracontrol.v_actividades_vencidas TO 'rol_lider_obra';

-- 2.4 TRABAJADOR: solo consulta lo que tiene asignado
GRANT 'rol_base_seguimiento' TO 'rol_trabajador';
GRANT SELECT ON obracontrol.t_trabajador TO 'rol_trabajador';

-- 2.5 SUPER_ADMIN: verifica entidades, cuentas, catálogos y parámetros
GRANT 'rol_base_catalogos' TO 'rol_super_admin';
GRANT SELECT, INSERT, UPDATE ON obracontrol.t_usuario         TO 'rol_super_admin';
GRANT SELECT, INSERT, UPDATE ON obracontrol.t_entidad         TO 'rol_super_admin';
GRANT SELECT, INSERT, UPDATE ON obracontrol.t_rol             TO 'rol_super_admin';
GRANT SELECT, INSERT, UPDATE ON obracontrol.t_material        TO 'rol_super_admin';
GRANT SELECT, INSERT, UPDATE ON obracontrol.t_tipo_evidencia  TO 'rol_super_admin';
GRANT SELECT, INSERT, UPDATE ON obracontrol.t_tipo_novedad    TO 'rol_super_admin';
GRANT SELECT, UPDATE         ON obracontrol.t_parametro       TO 'rol_super_admin';
GRANT SELECT ON obracontrol.t_cliente               TO 'rol_super_admin';
GRANT SELECT ON obracontrol.t_trabajador            TO 'rol_super_admin';
GRANT SELECT ON obracontrol.t_solicitud             TO 'rol_super_admin';
GRANT SELECT ON obracontrol.t_solicitud_entidad     TO 'rol_super_admin';
GRANT SELECT ON obracontrol.t_cotizacion            TO 'rol_super_admin';
GRANT SELECT ON obracontrol.t_obra                  TO 'rol_super_admin';
GRANT SELECT ON obracontrol.t_resena                TO 'rol_super_admin';
GRANT SELECT ON obracontrol.t_bitacora_proceso      TO 'rol_super_admin';
GRANT SELECT ON obracontrol.v_estado_solicitud      TO 'rol_super_admin';
GRANT SELECT ON obracontrol.v_entidades_verificadas TO 'rol_super_admin';
GRANT SELECT ON obracontrol.v_resumen_obra          TO 'rol_super_admin';
GRANT SELECT ON obracontrol.v_actividades_vencidas  TO 'rol_super_admin';
GRANT SELECT ON obracontrol.v_bitacora_procesos     TO 'rol_super_admin';
GRANT EXECUTE ON PROCEDURE obracontrol.sp_expirar_solicitudes     TO 'rol_super_admin';
GRANT EXECUTE ON PROCEDURE obracontrol.sp_actualizar_avance_obras TO 'rol_super_admin';
GRANT EXECUTE ON PROCEDURE obracontrol.sp_publicar_avances        TO 'rol_super_admin';

-- 2.6 DESARROLLADOR: todo sobre la base (no usar en producción)
GRANT ALL PRIVILEGES ON obracontrol.* TO 'rol_desarrollador';


-- =====================================================================
-- 3. CONSULTAR LOS PERMISOS
-- =====================================================================
-- SHOW GRANTS FOR 'rol_cliente';
-- SHOW GRANTS FOR 'rol_cliente' USING 'rol_base_seguimiento';
-- SELECT * FROM mysql.role_edges;


-- =====================================================================
-- 4. USUARIOS DE CONEXIÓN (descomentar y CAMBIAR las contraseñas)
--    El backend se conecta con una cuenta por rol; qué usuario final
--    hace qué se sigue controlando con t_usuario.id_rol.
-- =====================================================================
-- CREATE USER IF NOT EXISTS 'oc_cliente'@'%'       IDENTIFIED BY 'CAMBIAR_clave_1';
-- CREATE USER IF NOT EXISTS 'oc_admin_entidad'@'%' IDENTIFIED BY 'CAMBIAR_clave_2';
-- CREATE USER IF NOT EXISTS 'oc_lider_obra'@'%'    IDENTIFIED BY 'CAMBIAR_clave_3';
-- CREATE USER IF NOT EXISTS 'oc_trabajador'@'%'    IDENTIFIED BY 'CAMBIAR_clave_4';
-- CREATE USER IF NOT EXISTS 'oc_super_admin'@'%'   IDENTIFIED BY 'CAMBIAR_clave_5';
-- CREATE USER IF NOT EXISTS 'oc_dev'@'localhost'   IDENTIFIED BY 'CAMBIAR_clave_6';
--
-- GRANT 'rol_cliente'       TO 'oc_cliente'@'%';
-- GRANT 'rol_admin_entidad' TO 'oc_admin_entidad'@'%';
-- GRANT 'rol_lider_obra'    TO 'oc_lider_obra'@'%';
-- GRANT 'rol_trabajador'    TO 'oc_trabajador'@'%';
-- GRANT 'rol_super_admin'   TO 'oc_super_admin'@'%';
-- GRANT 'rol_desarrollador' TO 'oc_dev'@'localhost';
--
-- -- sin esto el rol existe pero no se activa al conectarse
-- SET DEFAULT ROLE ALL TO 'oc_cliente'@'%', 'oc_admin_entidad'@'%', 'oc_lider_obra'@'%',
--                         'oc_trabajador'@'%', 'oc_super_admin'@'%', 'oc_dev'@'localhost';

-- =====================================================================
-- FIN 06_roles_y_permisos.sql   (8 roles)
-- =====================================================================