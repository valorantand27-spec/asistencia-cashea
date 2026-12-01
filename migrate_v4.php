<?php
/**
 * migrate_v4.php - Migración para Sistema de Usuarios Individuales (admin, coordinadores y supervisores nombre.apellido)
 */
require_once __DIR__ . '/config.php';

$pdo = getDBConnection();

echo "=== MIGRACIÓN V4: USUARIOS Y AUDITORÍA POR USUARIO ===\n";

$cols = $pdo->query("PRAGMA table_info(usuarios)")->fetchAll(PDO::FETCH_COLUMN, 1);

if (!in_array('activo', $cols)) {
    $pdo->exec("ALTER TABLE usuarios ADD COLUMN activo INTEGER DEFAULT 1");
    echo "Columna activo agregada a usuarios.\n";
}

if (!in_array('created_at', $cols)) {
    $pdo->exec("ALTER TABLE usuarios ADD COLUMN created_at DATETIME DEFAULT NULL");
    $pdo->exec("UPDATE usuarios SET created_at = CURRENT_TIMESTAMP WHERE created_at IS NULL");
    echo "Columna created_at agregada a usuarios.\n";
}

// Limpiar antiguos usuarios genéricos si estaban creados de la versión inicial (sin punto, excepto admin)
$stmtOld = $pdo->query("SELECT id, username, supervisor_id FROM usuarios WHERE username = 'coordinador' OR (supervisor_id IS NOT NULL AND username NOT LIKE '%.%')");
$olds = $stmtOld->fetchAll();
if (!empty($olds)) {
    $delStmt = $pdo->prepare("DELETE FROM usuarios WHERE id = ?");
    foreach ($olds as $o) {
        $delStmt->execute([$o['id']]);
    }
    echo "Usuarios antiguos sin formato nombre.apellido actualizados.\n";
}

// Crear/sincronizar usuarios oficiales
sincronizarUsuariosPorDefecto($pdo);

$totalUsers = $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
echo "Usuarios sincronizados exitosamente. Total usuarios activos: {$totalUsers}\n";
