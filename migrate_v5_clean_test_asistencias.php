<?php
/**
 * migrate_v5_clean_test_asistencias.php
 * Limpia de forma única e idempotente los registros de prueba anteriores al 2026-12-01
 * conservando intactos los supervisores, analistas y usuarios.
 */
require_once __DIR__ . '/config.php';

$pdo = getDBConnection();

$pdo->exec("
    CREATE TABLE IF NOT EXISTS sistema_flags (
        clave TEXT PRIMARY KEY,
        valor TEXT,
        executed_at DATETIME DEFAULT CURRENT_TIMESTAMP
    )
");

$stmtCheck = $pdo->prepare("SELECT valor FROM sistema_flags WHERE clave = ?");
$stmtCheck->execute(['clean_pre_dic_2026_test']);

if (!$stmtCheck->fetch()) {
    $delAsis = $pdo->exec("DELETE FROM asistencias WHERE fecha < '2026-12-01'");
    $delAudit = $pdo->exec("DELETE FROM auditoria_asistencias WHERE fecha_asistencia < '2026-12-01'");
    $delAdh = $pdo->exec("DELETE FROM adh_calculos WHERE fecha < '2026-12-01'");

    $pdo->prepare("INSERT INTO sistema_flags (clave, valor) VALUES (?, '1')")->execute(['clean_pre_dic_2026_test']);
    echo "Limpieza completada: {$delAsis} asistencias, {$delAudit} auditorías y {$delAdh} cálculos ADH de prueba eliminados. Supervisores, analistas y usuarios preservados.\n";
} else {
    echo "Limpieza pre-diciembre 2026 ya había sido ejecutada anteriormente.\n";
}
