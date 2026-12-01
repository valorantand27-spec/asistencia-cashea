<?php
/**
 * api/export_asistencia.php - Exportación a Excel de cualquier mes de asistencia
 */
require_once __DIR__ . '/../config.php';
requireAuth(false);

$pdo = getDBConnection();
actualizarEstadosAutomaticos($pdo);

$anio = isset($_GET['anio']) ? intval($_GET['anio']) : intval(date('Y'));
$mes = isset($_GET['mes']) ? intval($_GET['mes']) : intval(date('m'));

$parseMulti = function($val) {
    if (empty($val)) return [];
    if (is_array($val)) return array_values(array_filter(array_map('trim', $val)));
    $parts = explode(',', strval($val));
    return array_values(array_filter(array_map('trim', $parts)));
};

$rawSup = $_GET['supervisor_id'] ?? ($_GET['supervisores'] ?? '');
$supervisorIds = array_values(array_filter(array_map('intval', $parseMulti($rawSup)), function($id) { return $id > 0; }));

$rawHor = $_GET['horario'] ?? ($_GET['horarios'] ?? '');
$horarios = $parseMulti($rawHor);

$rawRot = $_GET['rotacion'] ?? ($_GET['rotaciones'] ?? '');
$rotaciones = $parseMulti($rawRot);

$rawEst = $_GET['estado'] ?? ($_GET['estados'] ?? '');
$estados = $parseMulti($rawEst);

$busqueda = isset($_GET['busqueda']) && $_GET['busqueda'] !== '' ? trim($_GET['busqueda']) : null;

$diasEnMes = cal_days_in_month(CAL_GREGORIAN, $mes, $anio);
$diasSemanaNom = ['1' => 'Lun', '2' => 'Mar', '3' => 'Mié', '4' => 'Jue', '5' => 'Vie', '6' => 'Sáb', '7' => 'Dom'];
$mesesNom = [
    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
    7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
];
$mesNombre = $mesesNom[$mes] ?? "Mes_$mes";

// Días del mes
$diasHeader = [];
for ($d = 1; $d <= $diasEnMes; $d++) {
    $fecha = sprintf("%04d-%02d-%02d", $anio, $mes, $d);
    $w = date('N', strtotime($fecha));
    $diasHeader[] = [
        'dia' => $d,
        'fecha' => $fecha,
        'nombre_dia' => $diasSemanaNom[$w],
        'es_fin_semana' => ($w == 6 || $w == 7)
    ];
}

// Filtros de analistas con soporte múltiple
$where = ["1=1"];
$params = [];

if (!empty($supervisorIds)) {
    $placeholders = implode(',', array_fill(0, count($supervisorIds), '?'));
    $where[] = "a.supervisor_id IN ($placeholders)";
    foreach ($supervisorIds as $sid) {
        $params[] = $sid;
    }
}
if (!empty($horarios)) {
    $placeholders = implode(',', array_fill(0, count($horarios), '?'));
    $where[] = "a.horario IN ($placeholders)";
    foreach ($horarios as $h) {
        $params[] = $h;
    }
}
if (!empty($rotaciones)) {
    $placeholders = implode(',', array_fill(0, count($rotaciones), '?'));
    $where[] = "a.rotacion IN ($placeholders)";
    foreach ($rotaciones as $r) {
        $params[] = $r;
    }
}
if (!empty($estados)) {
    $placeholders = implode(',', array_fill(0, count($estados), '?'));
    $where[] = "a.estado IN ($placeholders)";
    foreach ($estados as $e) {
        $params[] = $e;
    }
}
if ($busqueda !== null) {
    $where[] = "(a.nombres LIKE ? OR a.apellidos LIKE ? OR a.cedula LIKE ? OR a.correo LIKE ? OR a.id_intercom LIKE ?)";
    $term = "%{$busqueda}%";
    $params[] = $term; $params[] = $term; $params[] = $term; $params[] = $term; $params[] = $term;
}

// Excluir analistas cuyo egreso fue en un mes anterior al mes consultado
$fechaInicio = sprintf("%04d-%02d-01", $anio, $mes);
$fechaFin = sprintf("%04d-%02d-%02d", $anio, $mes, $diasEnMes);
$where[] = "NOT (a.estado = 'Egreso' AND (COALESCE(a.fecha_egreso, a.fecha_culminacion) IS NULL OR COALESCE(a.fecha_egreso, a.fecha_culminacion) < ?))";
$params[] = $fechaInicio;

$sqlAnalistas = "
    SELECT a.*, s.nombre AS supervisor_nombre 
    FROM analistas a
    LEFT JOIN supervisores s ON a.supervisor_id = s.id
    WHERE " . implode(" AND ", $where) . "
    ORDER BY a.id ASC
";
$stmt = $pdo->prepare($sqlAnalistas);
$stmt->execute($params);
$analistas = $stmt->fetchAll();

// Obtener asistencias del mes

$stmtAsis = $pdo->prepare("
    SELECT analista_id, fecha, codigo, correo_enviado, comentario
    FROM asistencias
    WHERE fecha BETWEEN ? AND ?
");
$stmtAsis->execute([$fechaInicio, $fechaFin]);
$asistenciasRaw = $stmtAsis->fetchAll();

$asistenciasMap = [];
foreach ($asistenciasRaw as $as) {
    $asistenciasMap[$as['analista_id']][$as['fecha']] = [
        'codigo' => $as['codigo'],
        'correo_enviado' => intval($as['correo_enviado']),
        'comentario' => $as['comentario'] ?? ''
    ];
}

// Encabezados HTTP para descarga directa en formato Excel
$filename = "Asistencia_Cashea_Pagos_{$mesNombre}_{$anio}.xls";
header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"{$filename}\"");
header("Pragma: no-cache");
header("Expires: 0");

echo "\xEF\xBB\xBF"; // UTF-8 BOM
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Reporte de Asistencia</title>
    <style>
        body { font-family: Calibri, Arial, sans-serif; font-size: 11px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: center; }
        .th-title { background-color: #0f172a; color: #ffffff; font-size: 14px; font-weight: bold; text-align: left; }
        .th-subtitle { background-color: #1e293b; color: #facc15; font-size: 12px; font-weight: bold; text-align: left; }
        .th-header { background-color: #0f172a; color: #ffffff; font-weight: bold; }
        .th-day-weekend { background-color: #334155; color: #fef08a; font-weight: bold; }
        .th-day-normal { background-color: #1e293b; color: #ffffff; font-weight: bold; }
        .td-left { text-align: left; }
        .badge-ap { background-color: #34d399; color: #064e3b; font-weight: bold; }
        .badge-dl { background-color: #4b5563; color: #ffffff; font-weight: bold; }
        .badge-t  { background-color: #fed7aa; color: #9a3412; font-weight: bold; }
        .badge-j  { background-color: #fef08a; color: #854d0e; font-weight: bold; }
        .badge-e  { background-color: #38bdf8; color: #0c4a6e; font-weight: bold; }
        .badge-cal{ background-color: #ffffff; color: #1e293b; font-weight: bold; }
        .badge-r  { background-color: #fca5a5; color: #991b1b; font-weight: bold; }
        .badge-trans-pendiente { background-color: #fee2e2; color: #991b1b; font-weight: bold; }
        .badge-trans-ok { background-color: #dcfce7; color: #166534; font-weight: bold; }
    </style>
</head>
<body>
    <table>
        <tr>
            <td colspan="<?= 14 + $diasEnMes + 7 ?>" class="th-title">
                CASHEA PAGOS - REPORTE MENSUAL DE ASISTENCIA OPERATIVA
            </td>
        </tr>
        <tr>
            <td colspan="<?= 14 + $diasEnMes + 7 ?>" class="th-subtitle">
                Período: <?= htmlspecialchars($mesNombre) ?> <?= $anio ?> | Total Analistas: <?= count($analistas) ?> | Generado: <?= date('d/m/Y H:i:s') ?>
            </td>
        </tr>
        <tr>
            <!-- Metadatos del analista -->
            <th rowspan="2" class="th-header">N°</th>
            <th rowspan="2" class="th-header">Supervisor</th>
            <th rowspan="2" class="th-header">C.I</th>
            <th rowspan="2" class="th-header">Nombres y Apellidos</th>
            <th rowspan="2" class="th-header">Correo</th>
            <th rowspan="2" class="th-header">ID Intercom</th>
            <th rowspan="2" class="th-header">Rotación</th>
            <th rowspan="2" class="th-header">Horario</th>
            <th rowspan="2" class="th-header">Estado</th>
            <th rowspan="2" class="th-header">Transición ATI</th>
            <th rowspan="2" class="th-header">Días Transición</th>
            <th rowspan="2" class="th-header">Carta ATI</th>
            <th rowspan="2" class="th-header">Tardanzas (Mes)</th>
            <th rowspan="2" class="th-header">Alerta Abandono</th>

            <!-- Días del Mes (Fila 1: Nombres de los días) -->
            <?php foreach ($diasHeader as $d): ?>
                <th class="<?= $d['es_fin_semana'] ? 'th-day-weekend' : 'th-day-normal' ?>">
                    <?= $d['nombre_dia'] ?>
                </th>
            <?php endforeach; ?>

            <!-- Totales del mes -->
            <th colspan="7" class="th-header">Resumen de Códigos del Mes</th>
        </tr>
        <tr>
            <!-- Días del Mes (Fila 2: Número de los días) -->
            <?php foreach ($diasHeader as $d): ?>
                <th class="<?= $d['es_fin_semana'] ? 'th-day-weekend' : 'th-day-normal' ?>">
                    <?= $d['dia'] ?>
                </th>
            <?php endforeach; ?>

            <!-- Columnas individuales de totales -->
            <th style="background-color:#34d399; color:#064e3b; font-weight:bold;">Total AP</th>
            <th style="background-color:#fed7aa; color:#9a3412; font-weight:bold;">Total T</th>
            <th style="background-color:#fef08a; color:#854d0e; font-weight:bold;">Total J</th>
            <th style="background-color:#38bdf8; color:#0c4a6e; font-weight:bold;">Total E</th>
            <th style="background-color:#4b5563; color:#ffffff; font-weight:bold;">Total DL</th>
            <th style="background-color:#f1f5f9; color:#0f172a; font-weight:bold;">Total CAL</th>
            <th style="background-color:#fca5a5; color:#991b1b; font-weight:bold;">Total R</th>
        </tr>

        <?php 
        $idx = 1;
        foreach ($analistas as $a): 
            $aId = $a['id'];
            $nombreCompleto = $a['nombres'] . ' ' . $a['apellidos'];
            $esTransicion = intval($a['en_transicion_ati'] ?? 0);
            $cartaEnviada = intval($a['carta_transicion_enviada'] ?? 0);
            $diasTrans = $esTransicion ? calcularDiasTransicion($a['fecha_inicio_transicion'] ?: $a['fecha_ingreso']) : 0;

            $totAP = 0; $totT = 0; $totJ = 0; $totE = 0; $totDL = 0; $totCAL = 0; $totR = 0;
            $conteoEConsecutivas = 0;
            $esAbandono = false;
        ?>
        <tr>
            <td><?= $idx++ ?></td>
            <td class="td-left"><?= htmlspecialchars($a['supervisor_nombre'] ?? 'Sin Asignar') ?></td>
            <td style="mso-number-format:'\@';"><?= htmlspecialchars($a['cedula']) ?></td>
            <td class="td-left"><strong><?= htmlspecialchars($nombreCompleto) ?></strong></td>
            <td class="td-left"><?= htmlspecialchars($a['correo'] ?? '-') ?></td>
            <td style="mso-number-format:'\@';"><?= htmlspecialchars($a['id_intercom'] ?? '-') ?></td>
            <td><?= htmlspecialchars($a['rotacion']) ?></td>
            <td><?= htmlspecialchars($a['horario']) ?></td>
            <td><?= htmlspecialchars($a['estado']) ?></td>
            <td><?= $esTransicion ? 'SÍ (ATI -> Pagos)' : 'NO' ?></td>
            <td><?= $esTransicion ? "Día $diasTrans" : '-' ?></td>
            <td class="<?= $esTransicion ? ($cartaEnviada ? 'badge-trans-ok' : 'badge-trans-pendiente') : '' ?>">
                <?php 
                    if (!$esTransicion) echo '-';
                    elseif ($cartaEnviada) echo 'ENVIADA';
                    else echo 'PENDIENTE';
                ?>
            </td>

            <?php
            // Calcular días y códigos
            $celdasDias = [];
            $fechaEgresoRef = ($a['estado'] === 'Egreso') ? ($a['fecha_egreso'] ?: $a['fecha_culminacion']) : null;
            for ($d = 1; $d <= $diasEnMes; $d++) {
                $fecha = sprintf("%04d-%02d-%02d", $anio, $mes, $d);
                $asData = $asistenciasMap[$aId][$fecha] ?? null;
                $esLibreProgramado = esDiaLibreSegunRotacion($a['rotacion'], $fecha);
                $esDiaPostEgreso = ($fechaEgresoRef && $fecha >= $fechaEgresoRef);

                $cod = '';
                $comment = '';
                if ($asData) {
                    $cod = $asData['codigo'];
                    $comment = $asData['comentario'] ?? '';
                } elseif ($esDiaPostEgreso) {
                    $cod = 'R';
                    $comment = 'Egreso de la empresa';
                } elseif ($esLibreProgramado) {
                    $cod = 'DL';
                }

                // Conteo de totales
                if ($cod === 'AP') $totAP++;
                elseif ($cod === 'T') $totT++;
                elseif ($cod === 'J') $totJ++;
                elseif ($cod === 'E') {
                    $totE++;
                    $conteoEConsecutivas++;
                    if ($conteoEConsecutivas >= 3) $esAbandono = true;
                }
                elseif ($cod === 'DL') $totDL++;
                elseif ($cod === 'CAL') $totCAL++;
                elseif ($cod === 'R') $totR++;

                if ($cod !== 'E' && $cod !== 'DL') {
                    $conteoEConsecutivas = 0;
                }

                $clase = '';
                if ($cod === 'AP') $clase = 'badge-ap';
                elseif ($cod === 'DL') $clase = 'badge-dl';
                elseif ($cod === 'T') $clase = 'badge-t';
                elseif ($cod === 'J') $clase = 'badge-j';
                elseif ($cod === 'E') $clase = 'badge-e';
                elseif ($cod === 'CAL') $clase = 'badge-cal';
                elseif ($cod === 'R') $clase = 'badge-r';

                $celdasDias[] = [
                    'cod' => $cod,
                    'clase' => $clase,
                    'comment' => $comment
                ];
            }
            ?>

            <td style="font-weight:bold; <?= $totT > 0 ? 'background-color:#fed7aa;' : '' ?>"><?= $totT ?></td>
            <td style="font-weight:bold; <?= $esAbandono ? 'background-color:#ef4444; color:#ffffff;' : '' ?>">
                <?= $esAbandono ? 'ABANDONO' : '-' ?>
            </td>

            <!-- Imprimir días -->
            <?php foreach ($celdasDias as $c): ?>
                <td class="<?= $c['clase'] ?>" title="<?= htmlspecialchars($c['comment']) ?>">
                    <?= $c['cod'] ?: '-' ?>
                </td>
            <?php endforeach; ?>

            <!-- Imprimir totales -->
            <td><strong><?= $totAP ?></strong></td>
            <td><strong><?= $totT ?></strong></td>
            <td><strong><?= $totJ ?></strong></td>
            <td><strong><?= $totE ?></strong></td>
            <td><strong><?= $totDL ?></strong></td>
            <td><strong><?= $totCAL ?></strong></td>
            <td><strong><?= $totR ?></strong></td>
        </tr>
        <?php endforeach; ?>
    </table>
</body>
</html>
