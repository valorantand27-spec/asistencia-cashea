<?php
/**
 * migrate_v2.php - Migración para agregar soporte de Transición ATI a Pagos y actualización de 30 días
 */
require_once __DIR__ . '/config.php';

$pdo = getDBConnection();

// Verificar columnas existentes en 'analistas'
$cols = $pdo->query("PRAGMA table_info(analistas)")->fetchAll(PDO::FETCH_COLUMN, 1);

$seMigroPorPrimeraVez = false;

if (!in_array('en_transicion_ati', $cols)) {
    $pdo->exec("ALTER TABLE analistas ADD COLUMN en_transicion_ati INTEGER DEFAULT 0");
    $seMigroPorPrimeraVez = true;
    echo "Columna en_transicion_ati agregada.\n";
}

if (!in_array('fecha_inicio_transicion', $cols)) {
    $pdo->exec("ALTER TABLE analistas ADD COLUMN fecha_inicio_transicion DATE NULL");
    echo "Columna fecha_inicio_transicion agregada.\n";
}

if (!in_array('carta_transicion_enviada', $cols)) {
    $pdo->exec("ALTER TABLE analistas ADD COLUMN carta_transicion_enviada INTEGER DEFAULT 0");
    echo "Columna carta_transicion_enviada agregada.\n";
}

if (!in_array('fecha_carta_transicion', $cols)) {
    $pdo->exec("ALTER TABLE analistas ADD COLUMN fecha_carta_transicion DATE NULL");
    echo "Columna fecha_carta_transicion agregada.\n";
}

if ($seMigroPorPrimeraVez) {
    // Marcar analistas iniciales de ejemplo solo durante la primera migración
    $pdo->exec("
        UPDATE analistas 
        SET en_transicion_ati = 1, 
            fecha_inicio_transicion = date('now', '-14 days'), 
            carta_transicion_enviada = 0 
        WHERE id = 1
    ");

    $pdo->exec("
        UPDATE analistas 
        SET en_transicion_ati = 1, 
            fecha_inicio_transicion = date('now', '-28 days'), 
            carta_transicion_enviada = 1,
            fecha_carta_transicion = date('now', '-5 days')
        WHERE id = 2
    ");
}

echo "Migración completada con éxito.\n";
