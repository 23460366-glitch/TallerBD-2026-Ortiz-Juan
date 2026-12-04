-- ============================================================================
-- SCRIPT DE SEGURIDAD, ROLES Y PRIVILEGIOS - db_inventario
-- ============================================================================

-- 1. Creación de roles por perfil operativo
CREATE ROLE IF NOT EXISTS 'rol_app_inventario';
CREATE ROLE IF NOT EXISTS 'rol_auditor_lectura';

-- 2. Asignación de privilegios mínimos al rol de la aplicación web PHP
GRANT SELECT, INSERT, UPDATE, DELETE ON db_inventario.equipos TO 'rol_app_inventario';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_inventario.solicitantes TO 'rol_app_inventario';
GRANT SELECT, INSERT, UPDATE, DELETE ON db_inventario.encargados TO 'rol_app_inventario';
GRANT SELECT, INSERT, UPDATE ON db_inventario.prestamos TO 'rol_app_inventario';
GRANT SELECT, INSERT ON db_inventario.auditoria_prestamos TO 'rol_app_inventario';
GRANT SELECT ON db_inventario.vw_seguimiento_prestamos TO 'rol_app_inventario';
GRANT EXECUTE ON PROCEDURE db_inventario.sp_registrar_prestamo TO 'rol_app_inventario';
GRANT EXECUTE ON FUNCTION db_inventario.fn_dias_atraso TO 'rol_app_inventario';

-- 3. Asignación de privilegios de solo lectura para supervisión/auditoría
GRANT SELECT ON db_inventario.* TO 'rol_auditor_lectura';

-- 4. Creación de usuarios (en despliegue asignar contraseña solicitada: 12345678)
CREATE USER IF NOT EXISTS 'usrdb-16'@'localhost' IDENTIFIED BY 'CAMBIAR_PASSWORD_SEGURO';
CREATE USER IF NOT EXISTS 'usr_consulta'@'localhost' IDENTIFIED BY 'CAMBIAR_PASSWORD_LECTURA';

-- 5. Vinculación de roles y activación por defecto
GRANT 'rol_app_inventario' TO 'usrdb-16'@'localhost';
SET DEFAULT ROLE 'rol_app_inventario' FOR 'usrdb-16'@'localhost';

GRANT 'rol_auditor_lectura' TO 'usr_consulta'@'localhost';
SET DEFAULT ROLE 'rol_auditor_lectura' FOR 'usr_consulta'@'localhost';

FLUSH PRIVILEGES;