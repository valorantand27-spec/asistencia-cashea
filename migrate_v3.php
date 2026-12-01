<?php
/**
 * migrate_v3.php - Migración para tabla de Auditoría de Asistencias
 */
require_once __DIR__ . '/config.php';

$pdo = getDBConnection();

echo "=== MIGRACIÓN V3: TABLA DE AUDITORÍA ===\n";

if (DB_DRIVER === 'sqlite') {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS auditoria_asistencias (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            analista_id INTEGER NOT NULL,
            fecha_asistencia DATE NOT NULL,
            codigo_anterior VARCHAR(10),
            codigo_nuevo VARCHAR(10),
            comentario_anterior TEXT,
            comentario_nuevo TEXT,
            usuario_rol VARCHAR(50),
            usuario_nombre VARCHAR(100),
            origen VARCHAR(50),
            detalles TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (analista_id) REFERENCES analistas(id) ON DELETE CASCADE
        );

        CREATE INDEX IF NOT EXISTS idx_audit_analista_fecha ON auditoria_asistencias(analista_id, fecha_asistencia);
        CREATE INDEX IF NOT EXISTS idx_audit_created_at ON auditoria_asistencias(created_at);
    ");
} else {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS auditoria_asistencias (
            id INT AUTO_INCREMENT PRIMARY KEY,
            analista_id INT NOT NULL,
            fecha_asistencia DATE NOT NULL,
            codigo_anterior VARCHAR(10),
            codigo_nuevo VARCHAR(10),
            comentario_anterior TEXT,
            comentario_nuevo TEXT,
            usuario_rol VARCHAR(50),
            usuario_nombre VARCHAR(100),
            origen VARCHAR(50),
            detalles TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (analista_id) REFERENCES analistas(id) ON DELETE CASCADE,
            INDEX idx_audit_analista_fecha (analista_id, fecha_asistencia),
            INDEX idx_audit_created_at (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
}

echo "Tabla auditoria_asistencias e índices creados con éxito.\n";
