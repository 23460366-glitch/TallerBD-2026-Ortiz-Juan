-- ============================================================================
-- SISTEMA DE CONTROL DE PRÉSTAMOS DE EQUIPO TECNOLÓGICO
-- Base de Datos: db_inventario (MariaDB 11.8)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `db_inventario`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_uca1400_ai_ci;

USE `db_inventario`;

-- ----------------------------------------------------------------------------
-- 1. ESTRUCTURA DE TABLAS
-- ----------------------------------------------------------------------------

DROP TABLE IF EXISTS `auditoria_prestamos`;
DROP TABLE IF EXISTS `prestamos`;
DROP TABLE IF EXISTS `equipos`;
DROP TABLE IF EXISTS `solicitantes`;
DROP TABLE IF EXISTS `encargados`;

CREATE TABLE `encargados` (
  `id_encargado` INT(11) NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(150) NOT NULL,
  `rol` VARCHAR(50) DEFAULT 'soporte',
  PRIMARY KEY (`id_encargado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE `equipos` (
  `id_inventario` VARCHAR(50) NOT NULL,
  `descripcion` VARCHAR(150) NOT NULL,
  `categoria` VARCHAR(50) NOT NULL,
  `marca_modelo` VARCHAR(100) DEFAULT NULL,
  `condicion` VARCHAR(30) DEFAULT 'disponible',
  PRIMARY KEY (`id_inventario`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE `solicitantes` (
  `id_solicitante` VARCHAR(50) NOT NULL,
  `nombre_completo` VARCHAR(150) NOT NULL,
  `departamento` VARCHAR(100) NOT NULL,
  PRIMARY KEY (`id_solicitante`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

CREATE TABLE `prestamos` (
  `id_prestamo` INT(11) NOT NULL AUTO_INCREMENT,
  `id_inventario` VARCHAR(50) NOT NULL,
  `id_solicitante` VARCHAR(50) NOT NULL,
  `id_encargado` INT(11) NOT NULL,
  `fecha_prestamo` DATETIME DEFAULT CURRENT_TIMESTAMP(),
  `fecha_devolucion_prevista` DATETIME NOT NULL,
  `fecha_devolucion_real` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id_prestamo`),
  KEY `idx_prestamos_inventario` (`id_inventario`),
  KEY `idx_prestamos_solicitante` (`id_solicitante`),
  KEY `idx_prestamos_encargado` (`id_encargado`),
  CONSTRAINT `prestamos_ibfk_1` FOREIGN KEY (`id_inventario`) REFERENCES `equipos` (`id_inventario`),
  CONSTRAINT `prestamos_ibfk_2` FOREIGN KEY (`id_solicitante`) REFERENCES `solicitantes` (`id_solicitante`),
  CONSTRAINT `prestamos_ibfk_3` FOREIGN KEY (`id_encargado`) REFERENCES `encargados` (`id_encargado`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- Tabla de bitácora alimentada por los Triggers
CREATE TABLE `auditoria_prestamos` (
  `id_auditoria` INT(11) NOT NULL AUTO_INCREMENT,
  `id_prestamo` INT(11) NOT NULL,
  `id_inventario` VARCHAR(50) NOT NULL,
  `accion` VARCHAR(30) NOT NULL,
  `usuario_bd` VARCHAR(100) NOT NULL,
  `fecha_evento` DATETIME DEFAULT CURRENT_TIMESTAMP(),
  PRIMARY KEY (`id_auditoria`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_uca1400_ai_ci;

-- ----------------------------------------------------------------------------
-- 2. FUNCIÓN ALMACENADA: Calcula días de atraso de un préstamo
-- ----------------------------------------------------------------------------
DELIMITER //

CREATE FUNCTION `fn_dias_atraso`(p_id_prestamo INT)
RETURNS INT
DETERMINISTIC
READS SQL DATA
BEGIN
  DECLARE v_prevista DATETIME;
  DECLARE v_real DATETIME;
  DECLARE v_dias INT DEFAULT 0;

  SELECT fecha_devolucion_prevista, fecha_devolucion_real
  INTO v_prevista, v_real
  FROM prestamos
  WHERE id_prestamo = p_id_prestamo;

  IF v_prevista IS NULL THEN
    RETURN 0;
  END IF;

  IF v_real IS NOT NULL THEN
    SET v_dias = DATEDIFF(v_real, v_prevista);
  ELSE
    SET v_dias = DATEDIFF(NOW(), v_prevista);
  END IF;

  RETURN IF(v_dias > 0, v_dias, 0);
END //

-- ----------------------------------------------------------------------------
-- 3. PROCEDIMIENTO ALMACENADO: Registra préstamo validando disponibilidad
-- ----------------------------------------------------------------------------
CREATE PROCEDURE `sp_registrar_prestamo`(
  IN p_id_inventario VARCHAR(50),
  IN p_id_solicitante VARCHAR(50),
  IN p_id_encargado INT,
  IN p_fecha_prevista DATETIME
)
BEGIN
  DECLARE v_condicion VARCHAR(30);

  DECLARE EXIT HANDLER FOR SQLEXCEPTION
  BEGIN
    ROLLBACK;
    RESIGNAL;
  END;

  START TRANSACTION;

  SELECT condicion INTO v_condicion
  FROM equipos
  WHERE id_inventario = p_id_inventario
  FOR UPDATE;

  IF v_condicion IS NULL THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El equipo especificado no existe.';
  ELSEIF LOWER(v_condicion) <> 'disponible' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El equipo no se encuentra disponible para préstamo.';
  END IF;

  INSERT INTO prestamos (id_inventario, id_solicitante, id_encargado, fecha_devolucion_prevista)
  VALUES (p_id_inventario, p_id_solicitante, p_id_encargado, p_fecha_prevista);

  COMMIT;
END //

-- ----------------------------------------------------------------------------
-- 4. TRIGGERS: Sincronizan estado de equipo y registran bitácora
-- ----------------------------------------------------------------------------
CREATE TRIGGER `trg_prestamo_insert`
AFTER INSERT ON `prestamos`
FOR EACH ROW
BEGIN
  UPDATE equipos
  SET condicion = 'prestado'
  WHERE id_inventario = NEW.id_inventario;

  INSERT INTO auditoria_prestamos (id_prestamo, id_inventario, accion, usuario_bd)
  VALUES (NEW.id_prestamo, NEW.id_inventario, 'SALIDA_PRESTAMO', CURRENT_USER());
END //

CREATE TRIGGER `trg_prestamo_devolucion`
AFTER UPDATE ON `prestamos`
FOR EACH ROW
BEGIN
  IF OLD.fecha_devolucion_real IS NULL AND NEW.fecha_devolucion_real IS NOT NULL THEN
    UPDATE equipos
    SET condicion = 'disponible'
    WHERE id_inventario = NEW.id_inventario;

    INSERT INTO auditoria_prestamos (id_prestamo, id_inventario, accion, usuario_bd)
    VALUES (NEW.id_prestamo, NEW.id_inventario, 'DEVOLUCION_EQUIPO', CURRENT_USER());
  END IF;
END //

DELIMITER ;

-- ----------------------------------------------------------------------------
-- 5. VISTA CONSOLIDADA DE SEGUIMIENTO
-- ----------------------------------------------------------------------------
CREATE OR REPLACE VIEW `vw_seguimiento_prestamos` AS
SELECT
  p.id_prestamo,
  e.id_inventario,
  e.descripcion AS equipo,
  e.categoria,
  s.id_solicitante,
  s.nombre_completo AS solicitante,
  s.departamento,
  enc.nombre AS encargado,
  p.fecha_prestamo,
  p.fecha_devolucion_prevista,
  p.fecha_devolucion_real,
  fn_dias_atraso(p.id_prestamo) AS dias_atraso,
  CASE
    WHEN p.fecha_devolucion_real IS NOT NULL THEN 'Devuelto'
    WHEN NOW() > p.fecha_devolucion_prevista THEN 'Vencido'
    ELSE 'Activo'
  END AS estado_prestamo
FROM prestamos p
INNER JOIN equipos e ON p.id_inventario = e.id_inventario
INNER JOIN solicitantes s ON p.id_solicitante = s.id_solicitante
INNER JOIN encargados enc ON p.id_encargado = enc.id_encargado;