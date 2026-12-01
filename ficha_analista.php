<?php
/**
 * ficha_analista.php - Ficha Individual de Asistencia Mensual (Para Firmas de RRHH y Control Operativo)
 * Diseñada para visualización en pantalla y exportación/impresión directa en PDF con @media print.
 */
require_once __DIR__ . '/config.php';
requireAuth(false);

$pdo = getDBConnection();
actualizarEstadosAutomaticos($pdo);

$analistaId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$mes = isset($_GET['mes']) ? intval($_GET['mes']) : intval(date('m'));
$anio = isset($_GET['anio']) ? intval($_GET['anio']) : intval(date('Y'));

if (!$analistaId) {
    die("ID de analista no especificado.");
}

// Cargar analista
$stmt = $pdo->prepare("
    SELECT a.*, s.nombre AS supervisor_nombre, s.correo AS supervisor_correo
    FROM analistas a
    LEFT JOIN supervisores s ON a.supervisor_id = s.id
    WHERE a.id = ?
");
$stmt->execute([$analistaId]);
$analista = $stmt->fetch();

if (!$analista) {
    die("Analista no encontrado.");
}

$mesesNom = [
    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
    7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
];
$mesNombre = $mesesNom[$mes] ?? "Mes $mes";

$diasEnMes = cal_days_in_month(CAL_GREGORIAN, $mes, $anio);
$diasSemanaNom = ['1' => 'Lunes', '2' => 'Martes', '3' => 'Miércoles', '4' => 'Jueves', '5' => 'Viernes', '6' => 'Sábado', '7' => 'Domingo'];

// Cargar asistencias del mes
$fechaInicio = sprintf("%04d-%02d-01", $anio, $mes);
$fechaFin = sprintf("%04d-%02d-%02d", $anio, $mes, $diasEnMes);

$stmtAsis = $pdo->prepare("
    SELECT fecha, codigo, correo_enviado, comentario
    FROM asistencias
    WHERE analista_id = ? AND fecha BETWEEN ? AND ?
");
$stmtAsis->execute([$analistaId, $fechaInicio, $fechaFin]);
$asistenciasRaw = $stmtAsis->fetchAll();

$asistenciasMap = [];
foreach ($asistenciasRaw as $r) {
    $asistenciasMap[$r['fecha']] = $r;
}

// Contadores de estadísticas
$totales = [
    'AP' => 0,
    'DL' => 0,
    'T' => 0,
    'J' => 0,
    'E' => 0,
    'CAL' => 0,
    'R' => 0,
    'VACIO' => 0
];

$diasDetalle = [];
$fechaEgresoRef = ($analista['estado'] === 'Egreso') ? ($analista['fecha_egreso'] ?: $analista['fecha_culminacion']) : null;
for ($d = 1; $d <= $diasEnMes; $d++) {
    $fecha = sprintf("%04d-%02d-%02d", $anio, $mes, $d);
    $w = date('N', strtotime($fecha));
    $esLibreProgramado = esDiaLibreSegunRotacion($analista['rotacion'], $fecha);
    $esDiaPostEgreso = ($fechaEgresoRef && $fecha >= $fechaEgresoRef);

    $as = $asistenciasMap[$fecha] ?? null;
    if ($as) {
        $codigo = $as['codigo'];
        $comentario = $as['comentario'] ?? '';
        $correo = $as['correo_enviado'] ?? 1;
    } elseif ($esDiaPostEgreso) {
        $codigo = 'R';
        $comentario = 'Egreso de la empresa';
        $correo = 1;
    } else {
        $codigo = $esLibreProgramado ? 'DL' : '';
        $comentario = $esLibreProgramado ? 'Día Libre programado según rotación' : '';
        $correo = 1;
    }

    if (isset($totales[$codigo])) {
        $totales[$codigo]++;
    } else {
        $totales['VACIO']++;
    }

    $diasDetalle[] = [
        'dia' => $d,
        'fecha' => $fecha,
        'nombre_dia' => $diasSemanaNom[$w],
        'es_fin_semana' => ($w == 6 || $w == 7),
        'codigo' => $codigo,
        'comentario' => $comentario,
        'correo_enviado' => $correo,
        'es_libre_programado' => $esLibreProgramado
    ];
}

$diasLaborablesMes = $diasEnMes - $totales['DL'];
$asistenciasEfectivas = $totales['AP'] + $totales['T'];
$porcentajeCumplimiento = ($diasLaborablesMes > 0) ? round(($asistenciasEfectivas / $diasLaborablesMes) * 100, 1) : 100;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ficha de Asistencia - <?= htmlspecialchars($analista['nombres'] . ' ' . $analista['apellidos']) ?> (<?= $mesNombre ?> <?= $anio ?>)</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background-color: #ffffff !important;
                color: #000000 !important;
                font-size: 10pt;
            }
            .page-break {
                page-break-before: always;
            }
            @page {
                size: letter portrait;
                margin: 1.2cm 1cm 1.2cm 1cm;
            }
            .print-border {
                border-color: #94a3b8 !important;
            }
        }
        .badge-print {
            padding: 2px 6px;
            border-radius: 4px;
            font-weight: 800;
            font-size: 9px;
            display: inline-block;
        }
        .badge-print-AP { background-color: #d1fae5; color: #065f46; border: 1px solid #10b981; }
        .badge-print-DL { background-color: #f1f5f9; color: #334155; border: 1px solid #94a3b8; }
        .badge-print-T  { background-color: #fed7aa; color: #9a3412; border: 1px solid #f97316; }
        .badge-print-J  { background-color: #fef08a; color: #854d0e; border: 1px solid #eab308; }
        .badge-print-E  { background-color: #bae6fd; color: #075985; border: 1px solid #38bdf8; }
        .badge-print-CAL{ background-color: #ffffff; color: #1e293b; border: 1px solid #cbd5e1; }
        .badge-print-R  { background-color: #fecaca; color: #991b1b; border: 1px solid #ef4444; }
    </style>
</head>
<body class="bg-slate-100 min-h-screen py-8 px-4 font-sans text-slate-900">

    <!-- Barra de Herramientas Flotante (No Imprimible) -->
    <div class="no-print max-w-4xl mx-auto mb-6 bg-slate-900 text-white rounded-2xl shadow-xl p-4 flex flex-wrap items-center justify-between gap-3 border border-slate-800">
        <div class="flex items-center space-x-3">
            <a href="asistencia.php" class="px-3.5 py-2 bg-slate-800 hover:bg-slate-700 text-xs font-bold rounded-xl transition flex items-center space-x-2">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Volver a la Matriz</span>
            </a>
            <span class="text-slate-400">|</span>
            <div class="flex items-center space-x-2">
                <label class="text-xs text-slate-300 font-bold">Mes:</label>
                <select id="cambioMes" onchange="cambiarPeriodo()" class="bg-slate-800 text-white text-xs font-bold py-1.5 px-3 rounded-lg border border-slate-700 outline-none">
                    <?php for ($m = 1; $m <= 12; $m++): ?>
                        <option value="<?= $m ?>" <?= ($m == $mes) ? 'selected' : '' ?>><?= $mesesNom[$m] ?></option>
                    <?php endfor; ?>
                </select>
                <select id="cambioAnio" onchange="cambiarPeriodo()" class="bg-slate-800 text-white text-xs font-bold py-1.5 px-3 rounded-lg border border-slate-700 outline-none">
                    <option value="2025" <?= ($anio == 2025) ? 'selected' : '' ?>>2025</option>
                    <option value="2026" <?= ($anio == 2026) ? 'selected' : '' ?>>2026</option>
                    <option value="2027" <?= ($anio == 2027) ? 'selected' : '' ?>>2027</option>
                </select>
            </div>
        </div>

        <div class="flex items-center space-x-2">
            <button onclick="window.print()" class="px-5 py-2 bg-amber-500 hover:bg-amber-600 active:bg-amber-700 text-slate-950 font-black text-xs rounded-xl shadow-lg transition flex items-center space-x-2">
                <i class="fa-solid fa-print text-sm"></i>
                <span>Imprimir / Descargar PDF</span>
            </button>
        </div>
    </div>

    <!-- DOCUMENTO OFICIAL / HOJA MEMBRETADA PARA FIRMAS -->
    <div class="max-w-4xl mx-auto bg-white border border-slate-300 shadow-xl rounded-2xl p-8 print:p-0 print:border-none print:shadow-none">
        
        <!-- Cabecera Oficial -->
        <div class="border-b-2 border-slate-900 pb-4 mb-5 flex items-center justify-between">
            <div class="flex items-center space-x-3">
                <div class="w-12 h-12 bg-amber-400 text-slate-950 rounded-xl flex items-center justify-center font-black text-2xl shadow-sm">
                    C
                </div>
                <div>
                    <h1 class="text-xl font-black text-slate-900 tracking-tight uppercase">Cashea Pagos</h1>
                    <p class="text-xs font-bold text-slate-500 tracking-wider uppercase">Operaciones &middot; Gestión de Control de Asistencia y Nómina</p>
                </div>
            </div>
            <div class="text-right">
                <span class="inline-block px-3 py-1 bg-amber-100 text-amber-950 font-black text-xs uppercase rounded-md tracking-wider mb-1 border border-amber-300">
                    Período: <?= $mesNombre ?> <?= $anio ?>
                </span>
                <p class="text-[10px] text-slate-400 font-medium">Emisión: <?= date('d/m/Y h:i A') ?></p>
            </div>
        </div>

        <!-- Título del Documento -->
        <div class="text-center bg-slate-900 text-white py-2 px-4 rounded-xl mb-5 print:bg-slate-900 print:text-white">
            <h2 class="text-sm font-black uppercase tracking-wider">Ficha de Conformidad Mensual de Asistencia y Adherencia</h2>
        </div>

        <!-- Datos del Analista y Asignación Operativa -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 bg-slate-50 border border-slate-200 rounded-xl p-4 mb-5 text-xs">
            <div>
                <span class="block text-[10px] font-bold text-slate-400 uppercase">Analista:</span>
                <strong class="text-slate-900 text-sm"><?= htmlspecialchars($analista['nombres'] . ' ' . $analista['apellidos']) ?></strong>
            </div>
            <div>
                <span class="block text-[10px] font-bold text-slate-400 uppercase">Cédula de Identidad:</span>
                <strong class="text-slate-800 font-mono text-sm"><?= htmlspecialchars($analista['cedula']) ?></strong>
            </div>
            <div>
                <span class="block text-[10px] font-bold text-slate-400 uppercase">ID Intercom:</span>
                <strong class="text-slate-800 font-mono"><?= htmlspecialchars($analista['id_intercom'] ?: 'N/A') ?></strong>
            </div>
            <div>
                <span class="block text-[10px] font-bold text-slate-400 uppercase">Supervisor Inmediato:</span>
                <strong class="text-slate-900"><?= htmlspecialchars($analista['supervisor_nombre'] ?: 'Sin Asignar') ?></strong>
            </div>

            <div>
                <span class="block text-[10px] font-bold text-slate-400 uppercase">Horario del Turno:</span>
                <span class="font-bold text-slate-800"><?= htmlspecialchars($analista['horario']) ?></span>
            </div>
            <div>
                <span class="block text-[10px] font-bold text-slate-400 uppercase">Rotación (Días):</span>
                <span class="font-bold text-slate-800"><?= htmlspecialchars($analista['rotacion']) ?></span>
            </div>
            <div>
                <span class="block text-[10px] font-bold text-slate-400 uppercase">Fecha de Ingreso / Antigüedad:</span>
                <span class="text-slate-700"><?= date('d/m/Y', strtotime($analista['fecha_ingreso'])) ?> (<?= calcularAntiguedad($analista['fecha_ingreso']) ?>)</span>
            </div>
            <div>
                <span class="block text-[10px] font-bold text-slate-400 uppercase">Estado Operativo:</span>
                <span class="font-black <?= ($analista['estado'] === 'Regular') ? 'text-emerald-700' : 'text-amber-700' ?>"><?= htmlspecialchars($analista['estado']) ?></span>
                <?php if ($analista['en_transicion_ati']): ?>
                    <span class="block text-[9px] text-purple-700 font-bold">Transición ATI (Día <?= calcularDiasTransicion($analista['fecha_inicio_transicion'] ?: $analista['fecha_ingreso']) ?>)</span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Resumen de Métricas del Mes (Mini KPIs) -->
        <div class="grid grid-cols-4 sm:grid-cols-7 gap-2 mb-5 text-center text-xs">
            <div class="bg-emerald-50 border border-emerald-200 p-2 rounded-xl">
                <span class="text-[10px] font-bold text-emerald-800 block">Puntual (AP)</span>
                <span class="text-lg font-black text-emerald-700"><?= $totales['AP'] ?></span>
            </div>
            <div class="bg-slate-100 border border-slate-300 p-2 rounded-xl">
                <span class="text-[10px] font-bold text-slate-700 block">Días Libres (DL)</span>
                <span class="text-lg font-black text-slate-800"><?= $totales['DL'] ?></span>
            </div>
            <div class="bg-orange-50 border border-orange-200 p-2 rounded-xl">
                <span class="text-[10px] font-bold text-orange-800 block">Tardanzas (T)</span>
                <span class="text-lg font-black <?= ($totales['T'] >= 3) ? 'text-rose-600 font-extrabold' : 'text-orange-700' ?>"><?= $totales['T'] ?></span>
            </div>
            <div class="bg-yellow-50 border border-yellow-200 p-2 rounded-xl">
                <span class="text-[10px] font-bold text-yellow-800 block">Justificadas (J)</span>
                <span class="text-lg font-black text-yellow-700"><?= $totales['J'] ?></span>
            </div>
            <div class="bg-sky-50 border border-sky-200 p-2 rounded-xl">
                <span class="text-[10px] font-bold text-sky-800 block">Injustificadas (E)</span>
                <span class="text-lg font-black text-sky-700"><?= $totales['E'] ?></span>
            </div>
            <div class="bg-indigo-50 border border-indigo-200 p-2 rounded-xl">
                <span class="text-[10px] font-bold text-indigo-800 block">Capacitación</span>
                <span class="text-lg font-black text-indigo-700"><?= $totales['CAL'] ?></span>
            </div>
            <div class="bg-emerald-600 text-white p-2 rounded-xl shadow-xs">
                <span class="text-[10px] font-bold text-emerald-100 block">Cumplimiento</span>
                <span class="text-lg font-black"><?= $porcentajeCumplimiento ?>%</span>
            </div>
        </div>

        <!-- Tabla Diaria Detallada del Mes -->
        <div class="border border-slate-300 rounded-xl overflow-hidden mb-6">
            <table class="w-full text-left border-collapse text-[11px]">
                <thead>
                    <tr class="bg-slate-900 text-white font-bold uppercase text-[10px]">
                        <th class="py-2 px-3 text-center w-12 border-r border-slate-700">Día</th>
                        <th class="py-2 px-3 w-28 border-r border-slate-700">Fecha</th>
                        <th class="py-2 px-3 w-32 border-r border-slate-700">Día Semana</th>
                        <th class="py-2 px-3 text-center w-24 border-r border-slate-700">Código</th>
                        <th class="py-2 px-3">Observaciones / Justificaciones Registradas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 text-slate-800">
                    <?php foreach ($diasDetalle as $idx => $d): ?>
                        <?php 
                            $bg = ($idx % 2 === 0) ? 'bg-white' : 'bg-slate-50/70';
                            if ($d['es_fin_semana']) $bg = 'bg-slate-100/50';
                        ?>
                        <tr class="<?= $bg ?>">
                            <td class="py-1 px-3 text-center font-bold text-slate-500 border-r border-slate-200"><?= $d['dia'] ?></td>
                            <td class="py-1 px-3 font-mono font-medium border-r border-slate-200"><?= date('d/m/Y', strtotime($d['fecha'])) ?></td>
                            <td class="py-1 px-3 font-semibold text-slate-700 border-r border-slate-200"><?= $d['nombre_dia'] ?></td>
                            <td class="py-1 px-3 text-center border-r border-slate-200">
                                <?php if ($d['codigo']): ?>
                                    <span class="badge-print badge-print-<?= $d['codigo'] ?>">
                                        <?= $d['codigo'] ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-slate-300">-</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-1 px-3 text-slate-600 text-[10px] truncate max-w-xs">
                                <?= htmlspecialchars($d['comentario'] ?: '-') ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Declaración y Casillas de Firmas Oficiales para RRHH -->
        <div class="border border-slate-300 rounded-xl p-4 bg-slate-50/50 mb-4 text-xs">
            <p class="text-[11px] text-slate-600 mb-8 leading-relaxed text-justify">
                <strong>Declaración de Conformidad:</strong> Por medio de la presente, las partes firmantes certifican la veracidad de los registros de asistencia, tardanzas y justificaciones correspondientes al período indicado. Este documento sirve de constancia operativa para el cómputo de compensaciones, bonos e incidencias laborales de acuerdo con la normativa interna de Cashea Pagos.
            </p>

            <div class="grid grid-cols-3 gap-6 pt-6 text-center text-xs">
                <!-- Firma Analista -->
                <div>
                    <div class="border-b border-slate-900 pb-1 mb-2 h-14 flex items-end justify-center">
                        <span class="text-[10px] text-slate-400 italic">(Firma del Analista)</span>
                    </div>
                    <strong class="block text-slate-900 text-[11px]"><?= htmlspecialchars($analista['nombres'] . ' ' . $analista['apellidos']) ?></strong>
                    <span class="block text-[10px] text-slate-500 font-mono">C.I: <?= htmlspecialchars($analista['cedula']) ?></span>
                    <span class="text-[9px] text-slate-400 block font-semibold uppercase">Analista de Operaciones</span>
                </div>

                <!-- Firma Supervisor -->
                <div>
                    <div class="border-b border-slate-900 pb-1 mb-2 h-14 flex items-end justify-center">
                        <span class="text-[10px] text-slate-400 italic">(Firma del Supervisor)</span>
                    </div>
                    <strong class="block text-slate-900 text-[11px]"><?= htmlspecialchars($analista['supervisor_nombre'] ?: 'Supervisor Asignado') ?></strong>
                    <span class="block text-[10px] text-slate-500">Supervisión Directa</span>
                    <span class="text-[9px] text-slate-400 block font-semibold uppercase">Cashea Pagos</span>
                </div>

                <!-- Firma Coordinación / RRHH -->
                <div>
                    <div class="border-b border-slate-900 pb-1 mb-2 h-14 flex items-end justify-center">
                        <span class="text-[10px] text-slate-400 italic">(Firma y Sello)</span>
                    </div>
                    <strong class="block text-slate-900 text-[11px]">Coordinación de Operaciones</strong>
                    <span class="block text-[10px] text-slate-500">Gestión de Talento Humano / RRHH</span>
                    <span class="text-[9px] text-slate-400 block font-semibold uppercase">Validación Final</span>
                </div>
            </div>
        </div>

        <div class="text-center text-[10px] text-slate-400 font-mono">
            Documento generado digitalmente por el Sistema de Asistencia - Cashea Pagos &middot; ID Registro #<?= $analista['id'] ?>
        </div>
    </div>

    <script>
        function cambiarPeriodo() {
            const m = document.getElementById('cambioMes').value;
            const a = document.getElementById('cambioAnio').value;
            window.location.href = `ficha_analista.php?id=<?= $analistaId ?>&mes=${m}&anio=${a}`;
        }
    </script>
</body>
</html>
