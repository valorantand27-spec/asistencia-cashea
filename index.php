<?php
/**
 * index.php - Tablero Principal (Imagen 1: Supervisores y Total de Analistas Activos)
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/header.php';

$pdo = getDBConnection();
actualizarEstadosAutomaticos($pdo);

// Consulta del Tablero (Imagen 1)
$sql = "
    SELECT 
        s.id,
        s.nombre,
        s.correo,
        COUNT(CASE WHEN a.estado != 'Egreso' THEN 1 END) AS cant_ejecutivo,
        COUNT(CASE WHEN a.estado = 'Nuevo Ingreso' THEN 1 END) AS cant_nuevo_ingreso,
        COUNT(CASE WHEN a.estado = 'Regular' THEN 1 END) AS cant_regular,
        COUNT(CASE WHEN a.estado = 'Egreso' THEN 1 END) AS cant_egreso
    FROM supervisores s
    LEFT JOIN analistas a ON a.supervisor_id = s.id
    WHERE s.activo = 1
    GROUP BY s.id, s.nombre, s.correo
    ORDER BY cant_ejecutivo DESC, s.nombre ASC
";
$stmt = $pdo->query($sql);
$supervisores = $stmt->fetchAll();

$totalAnalistasActivos = 0;
$totalNuevos = 0;
$totalRegulares = 0;
$totalEgresos = 0;

foreach ($supervisores as $sup) {
    $totalAnalistasActivos += intval($sup['cant_ejecutivo']);
    $totalNuevos += intval($sup['cant_nuevo_ingreso']);
    $totalRegulares += intval($sup['cant_regular']);
    $totalEgresos += intval($sup['cant_egreso']);
}

// Analistas sin asignar
$stmtSin = $pdo->query("SELECT COUNT(*) AS total FROM analistas WHERE supervisor_id IS NULL AND estado != 'Egreso'");
$sinSupervisor = intval($stmtSin->fetch()['total']);
$totalAnalistasActivos += $sinSupervisor;

// Asistencias de hoy (para métricas rápidas)
$hoy = date('Y-m-d');
$stmtHoy = $pdo->prepare("
    SELECT 
        COUNT(CASE WHEN codigo = 'AP' THEN 1 END) as ap,
        COUNT(CASE WHEN codigo = 'T' THEN 1 END) as t,
        COUNT(CASE WHEN codigo = 'J' THEN 1 END) as j,
        COUNT(CASE WHEN codigo = 'E' THEN 1 END) as e,
        COUNT(CASE WHEN codigo = 'DL' THEN 1 END) as dl
    FROM asistencias 
    WHERE fecha = ?
");
$stmtHoy->execute([$hoy]);
$asistenciasHoy = $stmtHoy->fetch();
?>

<!-- Encabezado de la página -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <h1 class="text-2xl font-black text-slate-900 tracking-tight flex items-center space-x-2">
            <span>Tablero de Control Operativo</span>
            <span class="text-xs px-2.5 py-1 bg-amber-100 text-amber-800 rounded-md font-bold">Cashea Pagos</span>
        </h1>
        <p class="text-sm text-slate-500 mt-1">Supervisión en tiempo real de analistas activos por supervisor, cumplimiento de turnos y alertas.</p>
    </div>

    <!-- Botones de Acción Rápida (Admin / Coordinador) -->
    <div class="flex items-center space-x-2">
        <?php if (esAdminOCoordinador($currentRole)): ?>
            <a href="analistas.php?nuevo=1" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                <i class="fa-solid fa-user-plus mr-2 text-xs"></i> Registrar Analista
            </a>
            <a href="supervisores.php?nuevo=1" class="inline-flex items-center px-4 py-2 bg-slate-800 hover:bg-slate-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                <i class="fa-solid fa-user-tie mr-2 text-xs"></i> Registrar Supervisor
            </a>
        <?php endif; ?>
        <a href="asistencia.php" class="inline-flex items-center px-4 py-2 bg-amber-500 hover:bg-amber-600 text-slate-950 text-sm font-bold rounded-lg shadow-sm transition">
            <i class="fa-solid fa-calendar-days mr-2 text-xs"></i> Ir a Matriz
        </a>
    </div>
</div>

<!-- Tarjetas de Métricas Resumen -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm flex items-center justify-between">
        <div>
            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Total Analistas Activos</p>
            <h3 class="text-3xl font-extrabold text-slate-900 mt-1"><?= $totalAnalistasActivos ?></h3>
            <span class="inline-flex items-center text-[11px] text-emerald-600 font-medium mt-1">
                <i class="fa-solid fa-users mr-1"></i> <?= $totalRegulares ?> regulares
            </span>
        </div>
        <div class="w-12 h-12 bg-indigo-50 text-indigo-600 rounded-xl flex items-center justify-center text-xl font-bold">
            <i class="fa-solid fa-user-group"></i>
        </div>
    </div>

    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm flex items-center justify-between">
        <div>
            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Nuevos Ingresos</p>
            <h3 class="text-3xl font-extrabold text-amber-600 mt-1"><?= $totalNuevos ?></h3>
            <span class="inline-flex items-center text-[11px] text-slate-500 font-medium mt-1">
                <i class="fa-solid fa-clock mr-1"></i> Regla de 3 semanas activa
            </span>
        </div>
        <div class="w-12 h-12 bg-amber-50 text-amber-600 rounded-xl flex items-center justify-center text-xl font-bold">
            <i class="fa-solid fa-user-clock"></i>
        </div>
    </div>

    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm flex items-center justify-between">
        <div>
            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Supervisores en Nómina</p>
            <h3 class="text-3xl font-extrabold text-slate-900 mt-1"><?= count($supervisores) ?></h3>
            <span class="inline-flex items-center text-[11px] text-indigo-600 font-medium mt-1">
                <i class="fa-solid fa-check-circle mr-1"></i> Coordinación activa
            </span>
        </div>
        <div class="w-12 h-12 bg-emerald-50 text-emerald-600 rounded-xl flex items-center justify-center text-xl font-bold">
            <i class="fa-solid fa-user-tie"></i>
        </div>
    </div>

    <div class="bg-white rounded-xl p-5 border border-slate-200 shadow-sm flex items-center justify-between">
        <div>
            <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Egresos Registrados</p>
            <h3 class="text-3xl font-extrabold text-rose-600 mt-1"><?= $totalEgresos ?></h3>
            <span class="inline-flex items-center text-[11px] text-rose-500 font-medium mt-1">
                <i class="fa-solid fa-user-xmark mr-1"></i> Bloqueado en matriz con 'R'
            </span>
        </div>
        <div class="w-12 h-12 bg-rose-50 text-rose-600 rounded-xl flex items-center justify-center text-xl font-bold">
            <i class="fa-solid fa-user-slash"></i>
        </div>
    </div>
</div>

<!-- Layout Principal: Tablero de Supervisores (Imagen 1) y Panel de Alertas/Acciones -->
<div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

    <!-- Tablero Supervisor / Cant. ejecutivo (Exacto a la Imagen 1) -->
    <div class="lg:col-span-7 bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between bg-slate-50">
            <div>
                <h2 class="text-base font-bold text-slate-900 flex items-center space-x-2">
                    <i class="fa-solid fa-table-list text-amber-500"></i>
                    <span>Analistas Activos por Supervisor</span>
                </h2>
                <p class="text-xs text-slate-500">Distribución de ejecutivos asignados a cada supervisor</p>
            </div>
            <span class="text-xs px-2.5 py-1 bg-slate-200 text-slate-700 font-semibold rounded-md">
                <?= count($supervisores) ?> Registrados
            </span>
        </div>

        <div class="overflow-x-auto">
            <!-- Estilo exacto de la Imagen 1: Encabezado negro, celdas grises con bordes blancos nítidos -->
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-black text-white font-extrabold text-sm tracking-wide">
                        <th class="py-3 px-6 border-r border-slate-700 flex items-center justify-between">
                            <span>Supervisor</span>
                            <i class="fa-solid fa-arrow-down-wide-short text-xs text-slate-400"></i>
                        </th>
                        <th class="py-3 px-6 text-right w-48">
                            <div class="flex items-center justify-end space-x-2">
                                <span>Cant. ejecutivo</span>
                                <i class="fa-solid fa-arrow-down-wide-short text-xs text-slate-400"></i>
                            </div>
                        </th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-300 text-sm">
                    <?php foreach ($supervisores as $sup): ?>
                        <tr class="bg-slate-500 hover:bg-slate-600 text-white font-medium transition cursor-pointer" onclick="window.location.href='asistencia.php?supervisor_id=<?= $sup['id'] ?>'" title="Clic para ver asistencia de este equipo">
                            <td class="py-3.5 px-6 border-r border-slate-400">
                                <div class="flex items-center justify-between">
                                    <span class="font-bold tracking-wide text-white text-[15px]"><?= htmlspecialchars($sup['nombre']) ?></span>
                                    <span class="text-[11px] text-slate-200 opacity-80"><?= htmlspecialchars($sup['correo'] ?? '') ?></span>
                                </div>
                            </td>
                            <td class="py-3.5 px-6 text-right font-extrabold text-lg text-white">
                                <?= $sup['cant_ejecutivo'] ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if ($sinSupervisor > 0): ?>
                        <tr class="bg-amber-700 hover:bg-amber-800 text-white font-medium">
                            <td class="py-3 px-6 border-r border-amber-600">
                                <span class="font-bold text-amber-200">Sin Supervisor Asignado</span>
                            </td>
                            <td class="py-3 px-6 text-right font-extrabold text-lg text-amber-200">
                                <?= $sinSupervisor ?>
                            </td>
                        </tr>
                    <?php endif; ?>

                    <!-- Fila destacada de Total Analistas (como en la Imagen 1 con fondo azul oscuro/petróleo) -->
                    <tr class="bg-[#0f3b43] text-white font-extrabold text-base border-t-2 border-slate-400">
                        <td class="py-4 px-6 text-cyan-200 tracking-wide uppercase text-sm">
                            Total Analistas
                        </td>
                        <td class="py-4 px-6 text-right text-2xl font-black text-cyan-100">
                            <?= $totalAnalistasActivos ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <div class="p-3 bg-slate-50 border-t border-slate-200 text-xs text-slate-500 flex justify-between items-center">
            <span>* Haz clic en cualquier supervisor para ver su matriz de asistencia filtrada.</span>
            <?php if (esAdminOCoordinador($currentRole)): ?>
                <a href="supervisores.php" class="text-indigo-600 font-semibold hover:underline">Gestionar Supervisores &rarr;</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Panel Lateral: Reglas Clave y Alertas Operativas -->
    <div class="lg:col-span-5 space-y-6">

        <!-- Banner de Reglas del Sistema -->
        <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5">
            <h3 class="text-sm font-extrabold text-slate-900 mb-3 flex items-center space-x-2">
                <i class="fa-solid fa-circle-info text-indigo-600"></i>
                <span>Reglas de Negocio Implementadas</span>
            </h3>
            
            <ul class="space-y-3 text-xs text-slate-600">
                <li class="flex items-start space-x-2.5 p-2.5 rounded-lg bg-indigo-50 border border-indigo-100">
                    <i class="fa-solid fa-clock-rotate-left text-indigo-600 mt-0.5 text-sm"></i>
                    <div>
                        <strong class="text-slate-900 block font-bold">Paso Automático a Regular (30 Días Continuos)</strong>
                        Cualquier analista en estado "Nuevo Ingreso" pasa automáticamente a "Regular" al cumplirse 21 días de su fecha de registro.
                    </div>
                </li>

                <li class="flex items-start space-x-2.5 p-2.5 rounded-lg bg-amber-50 border border-amber-100">
                    <i class="fa-solid fa-envelope-open-text text-amber-600 mt-0.5 text-sm"></i>
                    <div>
                        <strong class="text-slate-900 block font-bold">Falta Justificada (J) con Correo Pendiente</strong>
                        Al marcar "J", se pregunta si ya envió correo. Si no ha enviado, se muestra una alerta visual parpadeante en ese analista y día hasta confirmarse.
                    </div>
                </li>

                <li class="flex items-start space-x-2.5 p-2.5 rounded-lg bg-rose-50 border border-rose-100">
                    <i class="fa-solid fa-triangle-exclamation text-rose-600 mt-0.5 text-sm"></i>
                    <div>
                        <strong class="text-slate-900 block font-bold">Alerta de Abandono (3 'E' Continuas)</strong>
                        Si un analista acumula 3 faltas injustificadas continuas, el sistema despliega una notificación de abandono laboral inmediato.
                    </div>
                </li>

                <li class="flex items-start space-x-2.5 p-2.5 rounded-lg bg-slate-100 border border-slate-200">
                    <i class="fa-solid fa-user-xmark text-slate-700 mt-0.5 text-sm"></i>
                    <div>
                        <strong class="text-slate-900 block font-bold">Marcado Automático 'R' en Egresos</strong>
                        Al colocar un analista como "Egreso", el sistema rellena con código 'R' todos los días restantes del mes actual.
                    </div>
                </li>
            </ul>
        </div>

        <!-- Módulo de Calculadora y WhatsApp Rápido -->
        <div class="bg-gradient-to-br from-slate-900 to-indigo-950 text-white rounded-xl shadow-md p-5 border border-slate-800">
            <div class="flex items-center justify-between mb-3">
                <span class="text-xs uppercase font-extrabold text-amber-400 tracking-wider">Reportes Operativos</span>
                <i class="fa-brands fa-whatsapp text-emerald-400 text-xl"></i>
            </div>
            <h4 class="text-base font-bold text-white">Calculadora ADH & Plantilla WhatsApp</h4>
            <p class="text-xs text-slate-300 mt-1 mb-4 leading-relaxed">
                Calcula la adherencia del turno automáticamente y copia el formato predefinido para compartir en grupos de WhatsApp al instante.
            </p>
            <div class="flex items-center space-x-2">
                <a href="adh.php" class="flex-1 py-2 text-center bg-amber-400 hover:bg-amber-500 text-slate-950 font-bold rounded-lg text-xs transition shadow">
                    Abrir Calculadora &rarr;
                </a>
                <a href="asistencia.php" class="flex-1 py-2 text-center bg-white/10 hover:bg-white/20 text-white font-semibold rounded-lg text-xs transition">
                    Ver Asistencia
                </a>
            </div>
        </div>

    </div>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
