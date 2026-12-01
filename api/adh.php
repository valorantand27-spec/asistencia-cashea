<?php
/**
 * api/adh.php - Calculadora ADH y Generador de Plantilla WhatsApp
 */
require_once __DIR__ . '/../config.php';
requireAuth(true);

$pdo = getDBConnection();
$action = $_REQUEST['action'] ?? 'get_latest';

// Función para mapear turno a formato de horario de la base de datos
function normalizarTurnoAHorario($turno) {
    $t = strtolower(trim($turno));
    if (strpos($t, '8:00') !== false || strpos($t, '08:00') !== false) {
        return '8:00am a 5:00pm';
    }
    if (strpos($t, '9:00am') !== false || strpos($t, '09:00am') !== false) {
        return '9:00am a 6:00pm';
    }
    if (strpos($t, '1:00') !== false || strpos($t, '01:00') !== false) {
        return '1:00pm a 10:00pm';
    }
    return ''; // Todos los turnos
}

if ($action === 'get_latest') {
    $fecha = $_GET['fecha'] ?? date('Y-m-d');
    $turno = $_GET['turno'] ?? '09:00am - 06:00pm';

    $stmt = $pdo->prepare("SELECT * FROM adh_calculos WHERE fecha = ? AND turno = ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$fecha, $turno]);
    $registro = $stmt->fetch();

    if (!$registro) {
        $stmtUltimo = $pdo->query("SELECT * FROM adh_calculos ORDER BY id DESC LIMIT 1");
        $registro = $stmtUltimo->fetch();
        if (!$registro) {
            $registro = [
                'fecha' => $fecha,
                'turno' => $turno,
                'requeridos' => 36,
                'convocados' => 38,
                'en_sala' => 29,
                'jornada_especial' => 25,
                'porcentaje_adh' => 150.0,
                'observaciones' => "- Inplant en modalidad remota (Genesis Mendez)\n- Asistencia completa"
            ];
        } else {
            $registro['fecha'] = $fecha;
            $registro['turno'] = $turno;
        }
    }

    jsonResponse(['status' => 'success', 'data' => $registro]);
}

if ($action === 'save') {
    $fecha = trim($_POST['fecha'] ?? date('Y-m-d'));
    $turno = trim($_POST['turno'] ?? '09:00am - 06:00pm');
    $requeridos = floatval($_POST['requeridos'] ?? 0);
    $convocados = floatval($_POST['convocados'] ?? 0);
    $enSala = floatval($_POST['en_sala'] ?? 0);
    $jornadaEspecial = floatval($_POST['jornada_especial'] ?? 0);
    $observaciones = trim($_POST['observaciones'] ?? '');

    // Cálculo del % de ADH: ((enSala + jornadaEspecial) / requeridos) * 100
    $porcentajeAdh = 0;
    if ($requeridos > 0) {
        $porcentajeAdh = round((($enSala + $jornadaEspecial) / $requeridos) * 100, 2);
    } elseif ($convocados > 0) {
        $porcentajeAdh = round(($enSala / $convocados) * 100, 2);
    }

    $stmt = $pdo->prepare("
        INSERT INTO adh_calculos (fecha, turno, requeridos, convocados, en_sala, jornada_especial, porcentaje_adh, observaciones)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$fecha, $turno, $requeridos, $convocados, $enSala, $jornadaEspecial, $porcentajeAdh, $observaciones]);

    jsonResponse([
        'status' => 'success',
        'message' => 'Cálculo ADH guardado correctamente.',
        'porcentaje_adh' => $porcentajeAdh
    ]);
}

if ($action === 'calcular_desde_asistencia') {
    $fecha = trim($_GET['fecha'] ?? date('Y-m-d'));
    $turno = trim($_GET['turno'] ?? '');
    $horario = normalizarTurnoAHorario($turno);

    // Contar analistas convocados (activos y no libres ese día)
    $sqlConvocados = "SELECT COUNT(*) as total FROM analistas WHERE estado != 'Egreso'";
    $paramsConv = [];
    if (!empty($horario)) {
        $sqlConvocados .= " AND horario = ?";
        $paramsConv[] = $horario;
    }
    $stmtConv = $pdo->prepare($sqlConvocados);
    $stmtConv->execute($paramsConv);
    $totalConvocados = intval($stmtConv->fetch()['total']);

    // Contar presentes en sala (AP + T) en la fecha seleccionada
    $sqlAsistentes = "
        SELECT 
            COUNT(*) as total,
            COALESCE(SUM(CASE WHEN asi.codigo = 'AP' THEN 1 ELSE 0 END), 0) as total_ap,
            COALESCE(SUM(CASE WHEN asi.codigo = 'T' THEN 1 ELSE 0 END), 0) as total_t
        FROM asistencias asi
        INNER JOIN analistas ana ON asi.analista_id = ana.id
        WHERE asi.fecha = ? AND asi.codigo IN ('AP', 'T') AND ana.estado != 'Egreso'
    ";
    $paramsAsis = [$fecha];
    if (!empty($horario)) {
        $sqlAsistentes .= " AND ana.horario = ?";
        $paramsAsis[] = $horario;
    }
    $stmtAsis = $pdo->prepare($sqlAsistentes);
    $stmtAsis->execute($paramsAsis);
    $resAsis = $stmtAsis->fetch();
    $totalEnSala = intval($resAsis['total'] ?? 0);

    jsonResponse([
        'status' => 'success',
        'fecha' => $fecha,
        'turno' => $turno,
        'horario_detectado' => $horario,
        'convocados_estimados' => $totalConvocados,
        'en_sala_detectados' => $totalEnSala,
        'ap_detectados' => intval($resAsis['total_ap'] ?? 0),
        't_detectados' => intval($resAsis['total_t'] ?? 0)
    ]);
}

jsonResponse(['status' => 'error', 'message' => 'Acción no encontrada.'], 404);
