-- Esquema opcional para MySQL / phpMyAdmin en XAMPP
-- Nombre sugerido de base de datos: asistencia_cashea

CREATE DATABASE IF NOT EXISTS `asistencia_cashea` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `asistencia_cashea`;

CREATE TABLE IF NOT EXISTS `supervisores` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `nombre` VARCHAR(255) NOT NULL,
    `correo` VARCHAR(255) NULL,
    `telefono` VARCHAR(50) NULL,
    `activo` TINYINT(1) DEFAULT 1,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `analistas` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `supervisor_id` INT NULL,
    `cedula` VARCHAR(50) NOT NULL UNIQUE,
    `nombres` VARCHAR(150) NOT NULL,
    `apellidos` VARCHAR(150) NOT NULL,
    `correo` VARCHAR(255) NULL,
    `id_intercom` VARCHAR(50) NULL,
    `fecha_ingreso` DATE NOT NULL,
    `fecha_culminacion` DATE NULL,
    `rotacion` VARCHAR(50) NOT NULL,
    `horario` VARCHAR(50) NOT NULL,
    `estado` ENUM('Nuevo Ingreso', 'Regular', 'Egreso') DEFAULT 'Nuevo Ingreso',
    `en_transicion_ati` TINYINT(1) DEFAULT 0,
    `fecha_inicio_transicion` DATE NULL,
    `carta_transicion_enviada` TINYINT(1) DEFAULT 0,
    `fecha_carta_transicion` DATE NULL,
    `fecha_egreso` DATE NULL,
    `motivo_egreso` TEXT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_analistas_supervisores` FOREIGN KEY (`supervisor_id`) REFERENCES `supervisores`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `asistencias` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `analista_id` INT NOT NULL,
    `fecha` DATE NOT NULL,
    `codigo` VARCHAR(10) NOT NULL,
    `correo_enviado` TINYINT(1) DEFAULT 0,
    `comentario` TEXT NULL,
    `updated_by` INT NULL,
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uk_analista_fecha` (`analista_id`, `fecha`),
    CONSTRAINT `fk_asistencias_analistas` FOREIGN KEY (`analista_id`) REFERENCES `analistas`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tabla de Auditoría de Cambios en Asistencia (Audit Log)
CREATE TABLE IF NOT EXISTS `auditoria_asistencias` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `analista_id` INT NOT NULL,
    `fecha_asistencia` DATE NOT NULL,
    `codigo_anterior` VARCHAR(10) NULL,
    `codigo_nuevo` VARCHAR(10) NULL,
    `comentario_anterior` TEXT NULL,
    `comentario_nuevo` TEXT NULL,
    `usuario_rol` VARCHAR(50) NULL,
    `usuario_nombre` VARCHAR(100) NULL,
    `origen` VARCHAR(50) NULL,
    `detalles` TEXT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`analista_id`) REFERENCES `analistas`(`id`) ON DELETE CASCADE,
    INDEX `idx_audit_analista_fecha` (`analista_id`, `fecha_asistencia`),
    INDEX `idx_audit_created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `adh_calculos` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `fecha` DATE NOT NULL,
    `turno` VARCHAR(100) NOT NULL,
    `requeridos` INT DEFAULT 0,
    `convocados` INT DEFAULT 0,
    `en_sala` INT DEFAULT 0,
    `jornada_especial` INT DEFAULT 0,
    `porcentaje_adh` DECIMAL(5,2) DEFAULT 0.00,
    `observaciones` TEXT NULL,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `usuarios` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(100) NOT NULL UNIQUE,
    `nombre` VARCHAR(200) NOT NULL,
    `rol` ENUM('admin', 'coordinador', 'supervisor') NOT NULL,
    `supervisor_id` INT NULL,
    `password` VARCHAR(255) NOT NULL,
    `activo` TINYINT(1) DEFAULT 1,
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
