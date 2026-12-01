<?php
/**
 * asistencia.php - Matriz de Asistencia Mensual (Imagen 4)
 * Solución de Scroll Horizontal (Columnas fijas 100% opacas)
 * Llenado Rápido por Teclado: Escritura directa (AP, DL, CAL, R guardan directo; T, J, E abren modal)
 * Navegación fluida tipo Excel con flechas y Enter
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/header.php';

$pdo = getDBConnection();
actualizarEstadosAutomaticos($pdo);

// Cargar supervisores para el filtro
$supervisores = $pdo->query("SELECT id, nombre FROM supervisores WHERE activo = 1 ORDER BY nombre ASC")->fetchAll();
$paramSupervisor = isset($_GET['supervisor_id']) ? intval($_GET['supervisor_id']) : '';

$mesActual = isset($_GET['mes']) ? intval($_GET['mes']) : intval(date('n'));
$anioActual = isset($_GET['anio']) ? intval($_GET['anio']) : intval(date('Y'));
$mesesNomTitulo = [
    1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
    7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
];
$tituloMesAnio = ($mesesNomTitulo[$mesActual] ?? 'Diciembre') . " {$anioActual} - Cashea (Pagos)";
?>

<!-- Encabezado con Selector de Mes y Año para Historial -->
<div class="mb-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
    <div>
        <div class="inline-flex items-center space-x-2 bg-amber-400 text-slate-950 px-3 py-1 font-black text-xs uppercase rounded-md tracking-wider mb-1">
            <i class="fa-solid fa-calendar-days text-slate-900"></i>
            <span id="badgeMesAnioTitulo"><?= htmlspecialchars($tituloMesAnio) ?></span>
        </div>
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Matriz de Control de Asistencia</h1>
        <p class="text-sm text-slate-500">
            Llenado rápido: Escribe directamente el código (<kbd class="px-1.5 py-0.5 bg-slate-200 rounded text-slate-800 font-mono font-bold">AP</kbd>, <kbd class="px-1.5 py-0.5 bg-slate-200 rounded text-slate-800 font-mono font-bold">DL</kbd>, <kbd class="px-1.5 py-0.5 bg-slate-200 rounded text-slate-800 font-mono font-bold">CAL</kbd>, <kbd class="px-1.5 py-0.5 bg-slate-200 rounded text-slate-800 font-mono font-bold">R</kbd> guardan al instante). Para <kbd class="px-1.5 py-0.5 bg-amber-200 rounded text-amber-900 font-mono font-bold">T</kbd>, <kbd class="px-1.5 py-0.5 bg-amber-200 rounded text-amber-900 font-mono font-bold">J</kbd> o <kbd class="px-1.5 py-0.5 bg-sky-200 rounded text-sky-900 font-mono font-bold">E</kbd> se abre el modal para ingresar el motivo obligatorio.
        </p>
    </div>

    <!-- Navegación de Meses (Historial), Acciones Operativas y Exportar -->
    <div class="flex flex-wrap items-center gap-2">
        <button onclick="abrirModalRangoLicencia()" class="inline-flex items-center px-3.5 py-2 bg-amber-500 hover:bg-amber-600 active:bg-amber-700 text-slate-950 text-xs font-black rounded-xl shadow-sm transition space-x-1.5" title="Marcar reposos médicos o permisos continuos en un rango de fechas">
            <i class="fa-solid fa-calendar-plus text-sm"></i>
            <span>Reposo / Licencia</span>
        </button>

        <button onclick="abrirModalAuditoria()" class="inline-flex items-center px-3.5 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-xl shadow-sm transition space-x-1.5" title="Ver Historial de Cambios y Auditoría de celdas">
            <i class="fa-solid fa-clock-rotate-left text-amber-400"></i>
            <span>Auditoría</span>
        </button>

        <button onclick="exportarExcelAsistencia()" class="inline-flex items-center px-3.5 py-2 bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white text-xs font-bold rounded-xl shadow-sm transition space-x-1.5">
            <i class="fa-solid fa-file-excel text-sm"></i>
            <span>Exportar a Excel</span>
        </button>

        <div class="flex items-center bg-white border border-slate-300 rounded-xl shadow-sm p-1.5 space-x-2">
            <button onclick="cambiarMesRelativo(-1)" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition" title="Mes Anterior">
                <i class="fa-solid fa-chevron-left text-xs"></i>
            </button>

            <select id="selectorMes" onchange="recargarMatriz()" class="text-xs font-bold text-slate-800 bg-transparent py-1 px-2 outline-none cursor-pointer">
                <?php foreach ($mesesNomTitulo as $numMes => $nomMes): ?>
                    <option value="<?= $numMes ?>" <?= ($mesActual === $numMes) ? 'selected' : '' ?>><?= $nomMes ?></option>
                <?php endforeach; ?>
            </select>

            <select id="selectorAnio" onchange="recargarMatriz()" class="text-xs font-bold text-slate-800 bg-transparent py-1 px-2 outline-none cursor-pointer">
                <?php for ($y = intval(date('Y')) - 1; $y <= intval(date('Y')) + 2; $y++): ?>
                    <option value="<?= $y ?>" <?= ($anioActual === $y) ? 'selected' : '' ?>><?= $y ?></option>
                <?php endfor; ?>
            </select>

            <button onclick="cambiarMesRelativo(1)" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 flex items-center justify-center transition" title="Mes Siguiente">
                <i class="fa-solid fa-chevron-right text-xs"></i>
            </button>
        </div>
    </div>
</div>

<!-- Barra de Leyenda de Códigos -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm p-3 mb-4">
    <div class="flex items-center justify-between flex-wrap gap-2 text-xs">
        <span class="font-bold text-slate-700 mr-2 flex items-center">
            <i class="fa-solid fa-keyboard text-amber-500 mr-2"></i> Teclas rápidas:
        </span>
        <div class="flex flex-wrap items-center gap-2">
            <span class="px-2.5 py-1 rounded badge-ap text-xs shadow-sm">AP : Asistencia Puntual</span>
            <span class="px-2.5 py-1 rounded badge-t text-xs shadow-sm">T : Tarde (Modal Nota)</span>
            <span class="px-2.5 py-1 rounded badge-j text-xs shadow-sm">J : Justificado (Modal Correo & Nota)</span>
            <span class="px-2.5 py-1 rounded badge-e text-xs shadow-sm">E : Falta Injustificada (Modal Nota)</span>
            <span class="px-2.5 py-1 rounded badge-dl text-xs shadow-sm">DL : Día Libre</span>
            <span class="px-2.5 py-1 rounded badge-cal text-xs shadow-sm">CAL : Capacitación</span>
            <span class="px-2.5 py-1 rounded badge-r text-xs shadow-sm">R : Retiro</span>
        </div>
        <div class="flex flex-wrap items-center gap-4 text-[11px] text-slate-500">
            <span class="flex items-center"><span class="w-3 h-3 rounded-full bg-rose-500 inline-block mr-1 animate-pulse"></span> Alerta Correo en 'J'</span>
            <span class="flex items-center"><span class="w-3 h-3 rounded-full bg-amber-400 inline-block mr-1"></span> 2 Tardanzas (Alerta)</span>
            <span class="flex items-center"><span class="w-3 h-3 rounded-full bg-rose-600 inline-block mr-1"></span> 3+ T (Amonestación) / 3 E (Abandono)</span>
        </div>
    </div>
</div>

<!-- Filtros de Asistencia con Selección Múltiple -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4 mb-5">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <!-- Búsqueda -->
        <div>
            <label class="block text-xs font-bold text-slate-700 mb-1">Buscar por C.I, Nombre, Correo o ID Intercom:</label>
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                <input type="text" id="filtroTexto" oninput="aplicarFiltrosMatriz()" placeholder="Ej: 26159641, Celis, 8993910..." class="w-full pl-8 pr-3 py-1.5 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:outline-none">
            </div>
        </div>

        <!-- Supervisor Asignado (Selección Múltiple) -->
        <div class="relative dropdown-multiselect" id="ms_supervisor" data-default="Todos los supervisores">
            <label class="block text-xs font-bold text-slate-700 mb-1 flex items-center justify-between">
                <span>Supervisor Asignado:</span>
                <span class="text-[10px] text-amber-600 font-semibold">(Múltiple)</span>
            </label>
            <button type="button" onclick="toggleDropdownMulti('ms_supervisor', event)" class="w-full py-1.5 px-3 text-xs border border-slate-300 rounded-lg bg-white flex items-center justify-between hover:border-amber-400 focus:ring-2 focus:ring-amber-500 focus:outline-none transition shadow-xs text-left">
                <span class="truncate text-slate-700 font-semibold label-texto">Todos los supervisores</span>
                <div class="flex items-center space-x-1.5 ml-1 shrink-0">
                    <span class="badge-count hidden px-1.5 py-0.2 bg-amber-500 text-slate-950 font-black text-[10px] rounded-full"></span>
                    <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-200 chevron-icon"></i>
                </div>
            </button>
            <div class="dropdown-panel hidden absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded-xl shadow-2xl z-50 p-2.5 space-y-1 max-h-64 overflow-y-auto custom-scroll">
                <div class="flex items-center justify-between pb-1.5 mb-1 border-b border-slate-100 text-[11px]">
                    <button type="button" onclick="seleccionarTodoMulti('ms_supervisor', true)" class="text-amber-600 hover:text-amber-800 font-bold">Seleccionar todos</button>
                    <button type="button" onclick="seleccionarTodoMulti('ms_supervisor', false)" class="text-slate-400 hover:text-slate-600 font-medium">Limpiar</button>
                </div>
                <?php foreach ($supervisores as $sup): ?>
                    <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-amber-50/70 cursor-pointer text-xs select-none">
                        <input type="checkbox" value="<?= $sup['id'] ?>" onchange="actualizarMultiSelect('ms_supervisor')" <?= ($paramSupervisor == $sup['id']) ? 'checked' : '' ?> class="w-4 h-4 text-amber-500 rounded border-slate-300 focus:ring-amber-400">
                        <span class="text-slate-800 font-medium"><?= htmlspecialchars($sup['nombre']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Horario del Turno (Selección Múltiple) -->
        <div class="relative dropdown-multiselect" id="ms_horario" data-default="Todos los horarios">
            <label class="block text-xs font-bold text-slate-700 mb-1 flex items-center justify-between">
                <span>Horario del Turno:</span>
                <span class="text-[10px] text-amber-600 font-semibold">(Múltiple)</span>
            </label>
            <button type="button" onclick="toggleDropdownMulti('ms_horario', event)" class="w-full py-1.5 px-3 text-xs border border-slate-300 rounded-lg bg-white flex items-center justify-between hover:border-amber-400 focus:ring-2 focus:ring-amber-500 focus:outline-none transition shadow-xs text-left">
                <span class="truncate text-slate-700 font-semibold label-texto">Todos los horarios</span>
                <div class="flex items-center space-x-1.5 ml-1 shrink-0">
                    <span class="badge-count hidden px-1.5 py-0.2 bg-amber-500 text-slate-950 font-black text-[10px] rounded-full"></span>
                    <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-200 chevron-icon"></i>
                </div>
            </button>
            <div class="dropdown-panel hidden absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded-xl shadow-2xl z-50 p-2.5 space-y-1 max-h-64 overflow-y-auto custom-scroll">
                <div class="flex items-center justify-between pb-1.5 mb-1 border-b border-slate-100 text-[11px]">
                    <button type="button" onclick="seleccionarTodoMulti('ms_horario', true)" class="text-amber-600 hover:text-amber-800 font-bold">Seleccionar todos</button>
                    <button type="button" onclick="seleccionarTodoMulti('ms_horario', false)" class="text-slate-400 hover:text-slate-600 font-medium">Limpiar</button>
                </div>
                <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-amber-50/70 cursor-pointer text-xs select-none">
                    <input type="checkbox" value="8:00am a 5:00pm" onchange="actualizarMultiSelect('ms_horario')" class="w-4 h-4 text-amber-500 rounded border-slate-300 focus:ring-amber-400">
                    <span class="text-slate-800 font-medium">8:00am a 5:00pm</span>
                </label>
                <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-amber-50/70 cursor-pointer text-xs select-none">
                    <input type="checkbox" value="9:00am a 6:00pm" onchange="actualizarMultiSelect('ms_horario')" class="w-4 h-4 text-amber-500 rounded border-slate-300 focus:ring-amber-400">
                    <span class="text-slate-800 font-medium">9:00am a 6:00pm</span>
                </label>
                <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-amber-50/70 cursor-pointer text-xs select-none">
                    <input type="checkbox" value="1:00pm a 10:00pm" onchange="actualizarMultiSelect('ms_horario')" class="w-4 h-4 text-amber-500 rounded border-slate-300 focus:ring-amber-400">
                    <span class="text-slate-800 font-medium">1:00pm a 10:00pm</span>
                </label>
            </div>
        </div>

        <!-- Rotación (Días libres) (Selección Múltiple) -->
        <div class="relative dropdown-multiselect" id="ms_rotacion" data-default="Todas las rotaciones">
            <label class="block text-xs font-bold text-slate-700 mb-1 flex items-center justify-between">
                <span>Rotación (Días libres):</span>
                <span class="text-[10px] text-amber-600 font-semibold">(Múltiple)</span>
            </label>
            <button type="button" onclick="toggleDropdownMulti('ms_rotacion', event)" class="w-full py-1.5 px-3 text-xs border border-slate-300 rounded-lg bg-white flex items-center justify-between hover:border-amber-400 focus:ring-2 focus:ring-amber-500 focus:outline-none transition shadow-xs text-left">
                <span class="truncate text-slate-700 font-semibold label-texto">Todas las rotaciones</span>
                <div class="flex items-center space-x-1.5 ml-1 shrink-0">
                    <span class="badge-count hidden px-1.5 py-0.2 bg-amber-500 text-slate-950 font-black text-[10px] rounded-full"></span>
                    <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-200 chevron-icon"></i>
                </div>
            </button>
            <div class="dropdown-panel hidden absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded-xl shadow-2xl z-50 p-2.5 space-y-1 max-h-64 overflow-y-auto custom-scroll">
                <div class="flex items-center justify-between pb-1.5 mb-1 border-b border-slate-100 text-[11px]">
                    <button type="button" onclick="seleccionarTodoMulti('ms_rotacion', true)" class="text-amber-600 hover:text-amber-800 font-bold">Seleccionar todas</button>
                    <button type="button" onclick="seleccionarTodoMulti('ms_rotacion', false)" class="text-slate-400 hover:text-slate-600 font-medium">Limpiar</button>
                </div>
                <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-amber-50/70 cursor-pointer text-xs select-none">
                    <input type="checkbox" value="L - V" onchange="actualizarMultiSelect('ms_rotacion')" class="w-4 h-4 text-amber-500 rounded border-slate-300 focus:ring-amber-400">
                    <span class="text-slate-800 font-medium">L - V (Lunes a Viernes)</span>
                </label>
                <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-amber-50/70 cursor-pointer text-xs select-none">
                    <input type="checkbox" value="M - S" onchange="actualizarMultiSelect('ms_rotacion')" class="w-4 h-4 text-amber-500 rounded border-slate-300 focus:ring-amber-400">
                    <span class="text-slate-800 font-medium">M - S (Martes a Sábado)</span>
                </label>
                <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-amber-50/70 cursor-pointer text-xs select-none">
                    <input type="checkbox" value="J - L" onchange="actualizarMultiSelect('ms_rotacion')" class="w-4 h-4 text-amber-500 rounded border-slate-300 focus:ring-amber-400">
                    <span class="text-slate-800 font-medium">J - L (Jueves a Lunes)</span>
                </label>
                <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-amber-50/70 cursor-pointer text-xs select-none">
                    <input type="checkbox" value="V - M" onchange="actualizarMultiSelect('ms_rotacion')" class="w-4 h-4 text-amber-500 rounded border-slate-300 focus:ring-amber-400">
                    <span class="text-slate-800 font-medium">V - M (Viernes a Martes)</span>
                </label>
                <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-amber-50/70 cursor-pointer text-xs select-none">
                    <input type="checkbox" value="M - D" onchange="actualizarMultiSelect('ms_rotacion')" class="w-4 h-4 text-amber-500 rounded border-slate-300 focus:ring-amber-400">
                    <span class="text-slate-800 font-medium">M - D (Miércoles a Domingo)</span>
                </label>
                <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-amber-50/70 cursor-pointer text-xs select-none">
                    <input type="checkbox" value="D - J" onchange="actualizarMultiSelect('ms_rotacion')" class="w-4 h-4 text-amber-500 rounded border-slate-300 focus:ring-amber-400">
                    <span class="text-slate-800 font-medium">D - J (Domingo a Jueves)</span>
                </label>
                <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-amber-50/70 cursor-pointer text-xs select-none">
                    <input type="checkbox" value="S - M" onchange="actualizarMultiSelect('ms_rotacion')" class="w-4 h-4 text-amber-500 rounded border-slate-300 focus:ring-amber-400">
                    <span class="text-slate-800 font-medium">S - M (Sábado a Miércoles)</span>
                </label>
            </div>
        </div>
    </div>
</div>

<!-- Contenedor Principal de la Matriz con Scroll Horizontal Impecable -->
<div class="bg-white rounded-xl border border-slate-300 shadow-md overflow-hidden mb-8 relative">
    
    <div id="loaderMatriz" class="py-16 text-center text-slate-500 hidden">
        <i class="fa-solid fa-spinner fa-spin text-3xl text-amber-500 mb-2"></i>
        <p class="text-xs font-semibold">Cargando matriz de asistencia...</p>
    </div>

    <!-- Indicador de guardado rápido -->
    <div id="quickSaveToast" class="absolute top-3 right-3 bg-slate-900/90 text-white text-[11px] font-bold px-3 py-1.5 rounded-lg shadow-lg hidden z-50 flex items-center space-x-1.5">
        <i class="fa-solid fa-check text-emerald-400"></i>
        <span id="quickSaveText">Guardado</span>
    </div>

    <div class="overflow-x-auto custom-scroll max-h-[75vh]" id="contenedorScrollMatriz">
        <table class="w-full border-separate border-spacing-0 text-[11px] text-center" id="tablaMatriz">
            <thead id="headerMatriz">
                <!-- Se inyecta dinámicamente con clases sólidas sticky-col-header -->
            </thead>
            <tbody id="bodyMatriz">
                <!-- Se inyecta dinámicamente -->
            </tbody>
        </table>
    </div>
</div>

<!-- Modal para Marcado Completo (Requerido para T, J, E o para editar notas) -->
<div id="modalMarcar" class="fixed inset-0 bg-slate-950/70 backdrop-blur-sm z-[110] hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
            <div>
                <h3 class="text-base font-black text-slate-900" id="modalMarcarTitulo">Justificar Falta / Novedad</h3>
                <p class="text-xs text-slate-500" id="modalMarcarSubtitulo">Analista y Fecha</p>
            </div>
            <button onclick="cerrarModalMarcar()" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="formMarcar" onsubmit="guardarMarcadoAsistencia(event)" class="space-y-4">
            <input type="hidden" id="marcarAnalistaId" value="">
            <input type="hidden" id="marcarFecha" value="">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">Código Seleccionado *</label>
                <div class="grid grid-cols-4 gap-2 text-center" id="selectorCodigos">
                    <button type="button" onclick="seleccionarCodigo('AP')" class="btn-cod py-2 rounded-lg font-bold text-xs badge-ap border-2 border-transparent transition" data-cod="AP">AP</button>
                    <button type="button" onclick="seleccionarCodigo('T')" class="btn-cod py-2 rounded-lg font-bold text-xs badge-t border-2 border-transparent transition" data-cod="T">T</button>
                    <button type="button" onclick="seleccionarCodigo('J')" class="btn-cod py-2 rounded-lg font-bold text-xs badge-j border-2 border-transparent transition" data-cod="J">J</button>
                    <button type="button" onclick="seleccionarCodigo('E')" class="btn-cod py-2 rounded-lg font-bold text-xs badge-e border-2 border-transparent transition" data-cod="E">E</button>
                    <button type="button" onclick="seleccionarCodigo('DL')" class="btn-cod py-2 rounded-lg font-bold text-xs badge-dl border-2 border-transparent transition" data-cod="DL">DL</button>
                    <button type="button" onclick="seleccionarCodigo('CAL')" class="btn-cod py-2 rounded-lg font-bold text-xs badge-cal border-2 border-transparent transition" data-cod="CAL">CAL</button>
                    <button type="button" onclick="seleccionarCodigo('R')" class="btn-cod py-2 rounded-lg font-bold text-xs badge-r border-2 border-transparent transition" data-cod="R">R</button>
                </div>
                <input type="hidden" id="marcarCodigo" value="AP">
            </div>

            <!-- Bloque Condicional para Justificado (J): ¿Ya envió el correo? -->
            <div id="bloqueCorreo" class="hidden bg-amber-50 border border-amber-200 rounded-xl p-3.5 space-y-2">
                <span class="text-xs font-bold text-amber-900 flex items-center">
                    <i class="fa-solid fa-envelope-open-text text-amber-600 mr-1.5"></i>
                    ¿Ya envió el correo de justificación?
                </span>
                <div class="space-y-1.5 text-xs font-semibold">
                    <label class="flex items-center space-x-2 cursor-pointer p-1.5 rounded hover:bg-amber-100/50">
                        <input type="radio" name="correo_enviado" value="1" id="correoSi" class="text-amber-600 focus:ring-amber-500">
                        <span class="text-slate-800">Sí, ya envió el correo correspondiente</span>
                    </label>
                    <label class="flex items-center space-x-2 cursor-pointer p-1.5 rounded hover:bg-amber-100/50">
                        <input type="radio" name="correo_enviado" value="0" id="correoNo" checked class="text-amber-600 focus:ring-amber-500">
                        <span class="text-rose-700 font-bold">No ha enviado el correo (Mostrará alerta en la celda)</span>
                    </label>
                </div>
            </div>

            <!-- Comentario Obligatorio -->
            <div id="bloqueComentario" class="space-y-1">
                <label class="block text-xs font-bold text-slate-700" id="labelComentario">
                    Comentario / Justificación de la novedad <span class="text-rose-600">*</span>
                </label>
                <textarea id="marcarComentario" rows="2.5" placeholder="Indique la justificación detallada..." class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:outline-none"></textarea>
                <span class="text-[10px] text-slate-400 block" id="avisoObligatorio">Obligatorio al registrar T, J o E.</span>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2">
                <button type="button" onclick="eliminarMarcadoCelda()" class="px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold rounded-lg transition flex items-center space-x-1" title="Borrar registro de esta celda">
                    <i class="fa-solid fa-trash-can"></i>
                    <span>Borrar Celda</span>
                </button>
                <div class="flex items-center space-x-2">
                    <button type="button" onclick="cerrarModalMarcar()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-lg">Cancelar</button>
                    <button type="submit" class="px-5 py-2 bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-black rounded-lg shadow-sm">Guardar Novedad</button>
                </div>
            </div>
        </form>
    </div>
</div>

<!-- Modal Rápido para Resolver Alerta de Correo Pendiente -->
<div id="modalResolverCorreo" class="fixed inset-0 bg-slate-950/70 backdrop-blur-sm z-[110] hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-sm w-full p-5 text-center border border-slate-200">
        <div class="w-12 h-12 bg-amber-100 text-amber-600 rounded-full flex items-center justify-center text-xl mx-auto mb-3">
            <i class="fa-solid fa-bell animate-bounce"></i>
        </div>
        <h3 class="text-base font-bold text-slate-900 mb-1">Alerta: Correo Pendiente</h3>
        <p class="text-xs text-slate-600 mb-4 leading-relaxed" id="resolverCorreoTexto">
            Este analista tiene falta Justificada (J) pero no ha reportado el correo.
        </p>

        <div class="flex items-center justify-center space-x-2">
            <button onclick="cerrarModalResolverCorreo()" class="px-3.5 py-2 bg-slate-100 text-slate-700 text-xs font-semibold rounded-lg">Cancelar</button>
            <button onclick="confirmarEnvioCorreoDirecto()" class="px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold rounded-lg shadow-sm flex items-center space-x-1.5">
                <i class="fa-solid fa-check"></i>
                <span>Confirmar Envío de Correo</span>
            </button>
        </div>
    </div>
</div>

<!-- Modal para Marcado de Reposos y Licencias por Rango de Fechas -->
<div id="modalRangoLicencia" class="fixed inset-0 bg-slate-950/70 backdrop-blur-sm z-[110] hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-lg w-full p-6 border border-slate-200 max-h-[92vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
            <div class="flex items-center space-x-2.5">
                <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center text-base">
                    <i class="fa-solid fa-calendar-plus"></i>
                </div>
                <div>
                    <h3 class="text-base font-black text-slate-900">Reposo Médico / Licencia por Rango</h3>
                    <p class="text-xs text-slate-500">Asigna automáticamente un rango completo de días continuos</p>
                </div>
            </div>
            <button onclick="cerrarModalRangoLicencia()" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="formRangoLicencia" onsubmit="guardarRangoLicencia(event)" class="space-y-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Analista *</label>
                <select id="rangoAnalistaId" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:outline-none">
                    <option value="">Seleccione un analista...</option>
                </select>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Fecha Inicio *</label>
                    <input type="date" id="rangoFechaInicio" required onchange="actualizarContadorRango()" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Fecha Fin *</label>
                    <input type="date" id="rangoFechaFin" required onchange="actualizarContadorRango()" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
            </div>
            <div id="rangoResumenDias" class="hidden text-[11px] font-bold text-amber-800 bg-amber-50 border border-amber-200 px-3 py-1.5 rounded-lg flex items-center">
                <i class="fa-solid fa-clock mr-1.5"></i>
                <span></span>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Código de Asistencia *</label>
                    <select id="rangoCodigo" class="w-full px-3 py-2 text-xs font-bold border border-slate-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:outline-none">
                        <option value="J">J - Justificado / Reposo</option>
                        <option value="CAL">CAL - Capacitación</option>
                        <option value="DL">DL - Día Libre / Compensatorio</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tipo de Licencia *</label>
                    <select id="rangoTipoLicencia" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:outline-none">
                        <option value="Reposo Médico">Reposo Médico (IVSS/Privado)</option>
                        <option value="Permiso Especial">Permiso Especial / Familiar</option>
                        <option value="Maternidad / Paternidad">Maternidad / Paternidad</option>
                        <option value="Vacaciones">Vacaciones Programadas</option>
                        <option value="Capacitación">Capacitación Extendida</option>
                        <option value="Otro">Otro</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">N° de Certificado / Soporte</label>
                    <input type="text" id="rangoCertificado" placeholder="Ej: IVSS-89241 / Soporte Correo" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Estado de Correo *</label>
                    <select id="rangoCorreoEnviado" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:outline-none">
                        <option value="1">Sí, correo soporte enviado</option>
                        <option value="0">No enviado (Mostrar alerta en celdas)</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Observaciones / Comentario Adicional</label>
                <textarea id="rangoComentario" rows="2" placeholder="Detalles médicos, permiso aprobado por coordinación, etc." class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:outline-none"></textarea>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end space-x-2">
                <button type="button" onclick="cerrarModalRangoLicencia()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-lg">Cancelar</button>
                <button type="submit" class="px-5 py-2 bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-black rounded-lg shadow-sm flex items-center space-x-1.5">
                    <i class="fa-solid fa-check-double"></i>
                    <span>Aplicar al Rango de Fechas</span>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal de Historial de Cambios y Auditoría (Audit Log) -->
<div id="modalAuditoria" class="fixed inset-0 bg-slate-950/70 backdrop-blur-sm z-[110] hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-5xl w-full max-h-[90vh] flex flex-col overflow-hidden border border-slate-200">
        <div class="p-5 border-b border-slate-200 flex items-center justify-between bg-slate-900 text-white">
            <div class="flex items-center space-x-3">
                <div class="w-9 h-9 rounded-xl bg-amber-400 text-slate-950 flex items-center justify-center text-base font-black">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
                <div>
                    <h3 class="text-base font-black">Historial de Cambios / Registro de Auditoría</h3>
                    <p class="text-xs text-slate-300" id="auditoriaSubtitulo">Trazabilidad completa de modificaciones en las celdas de asistencia</p>
                </div>
            </div>
            <button onclick="cerrarModalAuditoria()" class="text-slate-400 hover:text-white text-lg">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="p-4 bg-slate-50 border-b border-slate-200 flex flex-wrap items-center gap-3">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Filtrar por Analista</label>
                <select id="auditFiltroAnalista" onchange="cargarAuditoria()" class="w-full px-3 py-1.5 text-xs border border-slate-300 rounded-lg bg-white outline-none focus:ring-2 focus:ring-amber-500">
                    <option value="">Todos los analistas</option>
                </select>
            </div>
            <div>
                <label class="block text-[10px] font-bold text-slate-500 uppercase mb-1">Filtrar por Fecha Específica</label>
                <input type="date" id="auditFiltroFecha" onchange="cargarAuditoria()" class="px-3 py-1.5 text-xs border border-slate-300 rounded-lg bg-white outline-none focus:ring-2 focus:ring-amber-500">
            </div>
            <div class="self-end">
                <button type="button" onclick="limpiarFiltrosAuditoria()" class="px-3 py-1.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-bold rounded-lg">
                    Ver Todo el Mes
                </button>
            </div>
        </div>

        <div class="flex-1 overflow-y-auto p-4 custom-scroll">
            <table class="w-full text-left border-collapse text-xs">
                <thead class="bg-slate-100 text-slate-700 font-bold uppercase text-[10px] sticky top-0">
                    <tr>
                        <th class="py-2 px-3 border-b border-slate-200">Fecha y Hora</th>
                        <th class="py-2 px-3 border-b border-slate-200">Usuario / Rol</th>
                        <th class="py-2 px-3 border-b border-slate-200">Analista</th>
                        <th class="py-2 px-3 border-b border-slate-200 text-center">Día Asist.</th>
                        <th class="py-2 px-3 border-b border-slate-200 text-center">Cambio</th>
                        <th class="py-2 px-3 border-b border-slate-200">Motivo / Origen</th>
                    </tr>
                </thead>
                <tbody id="tablaAuditoriaBody" class="divide-y divide-slate-100">
                    <tr><td colspan="6" class="py-8 text-center text-slate-400">Cargando registros de auditoría...</td></tr>
                </tbody>
            </table>
        </div>

        <div class="p-3 border-t border-slate-200 bg-slate-50 flex items-center justify-between text-xs">
            <span id="auditTotalInfo" class="text-slate-500 font-semibold"></span>
            <button type="button" onclick="cerrarModalAuditoria()" class="px-4 py-1.5 bg-slate-800 text-white font-bold rounded-lg hover:bg-slate-900">Cerrar</button>
        </div>
    </div>
</div>

<script>
    let cacheMatriz = null;
    let analistaPendienteCorreo = null;
    let fechaPendienteCorreo = null;

    // Helpers para Filtros de Selección Múltiple
    function getValoresMultiSelect(idContainer) {
        const container = document.getElementById(idContainer);
        if (!container) return [];
        const checked = container.querySelectorAll('.dropdown-panel input[type="checkbox"]:checked');
        return Array.from(checked).map(cb => cb.value);
    }

    function toggleDropdownMulti(idContainer, event) {
        if (event) event.stopPropagation();
        const container = document.getElementById(idContainer);
        if (!container) return;
        const panel = container.querySelector('.dropdown-panel');
        const chevron = container.querySelector('.chevron-icon');
        const isHidden = panel.classList.contains('hidden');

        // Cerrar otros dropdowns abiertos
        document.querySelectorAll('.dropdown-multiselect .dropdown-panel').forEach(p => {
            if (p !== panel) p.classList.add('hidden');
        });
        document.querySelectorAll('.dropdown-multiselect .chevron-icon').forEach(c => {
            if (c !== chevron) c.classList.remove('rotate-180');
        });

        if (isHidden) {
            panel.classList.remove('hidden');
            if (chevron) chevron.classList.add('rotate-180');
        } else {
            panel.classList.add('hidden');
            if (chevron) chevron.classList.remove('rotate-180');
        }
    }

    function actualizarMultiSelect(idContainer, triggerReload = true) {
        const container = document.getElementById(idContainer);
        if (!container) return;
        const checked = container.querySelectorAll('.dropdown-panel input[type="checkbox"]:checked');
        const total = container.querySelectorAll('.dropdown-panel input[type="checkbox"]').length;
        const labelTexto = container.querySelector('.label-texto');
        const badgeCount = container.querySelector('.badge-count');
        const defaultText = container.getAttribute('data-default') || 'Todos';

        const count = checked.length;
        if (count === 0 || count === total) {
            labelTexto.textContent = defaultText;
            badgeCount.classList.add('hidden');
        } else if (count === 1) {
            const spanText = checked[0].closest('label').querySelector('span').textContent.trim();
            labelTexto.textContent = spanText;
            badgeCount.classList.add('hidden');
        } else {
            labelTexto.textContent = `${count} seleccionados`;
            badgeCount.textContent = count;
            badgeCount.classList.remove('hidden');
        }

        if (triggerReload) {
            recargarMatriz();
        }
    }

    function seleccionarTodoMulti(idContainer, selectAll) {
        const container = document.getElementById(idContainer);
        if (!container) return;
        const checkboxes = container.querySelectorAll('.dropdown-panel input[type="checkbox"]');
        checkboxes.forEach(cb => {
            cb.checked = selectAll;
        });
        actualizarMultiSelect(idContainer, true);
    }

    // Cerrar paneles al hacer clic fuera
    document.addEventListener('click', (e) => {
        if (!e.target.closest('.dropdown-multiselect')) {
            document.querySelectorAll('.dropdown-multiselect .dropdown-panel').forEach(p => p.classList.add('hidden'));
            document.querySelectorAll('.dropdown-multiselect .chevron-icon').forEach(c => c.classList.remove('rotate-180'));
        }
    });

    async function recargarMatriz() {
        const mes = document.getElementById('selectorMes').value;
        const anio = document.getElementById('selectorAnio').value;
        const sups = getValoresMultiSelect('ms_supervisor');
        const hors = getValoresMultiSelect('ms_horario');
        const rots = getValoresMultiSelect('ms_rotacion');
        const busq = document.getElementById('filtroTexto').value;

        document.getElementById('loaderMatriz').classList.remove('hidden');

        try {
            const params = new URLSearchParams({
                action: 'get_mes',
                anio: anio,
                mes: mes,
                supervisor_id: sups.join(','),
                horario: hors.join(','),
                rotacion: rots.join(','),
                busqueda: busq
            });

            const resp = await fetch(`api/asistencia.php?${params.toString()}`);
            const data = await resp.json();

            document.getElementById('loaderMatriz').classList.add('hidden');

            if (data.status === 'success') {
                cacheMatriz = data;
                document.getElementById('badgeMesAnioTitulo').textContent = `${data.mes_nombre} ${data.anio} - Cashea (Pagos)`;
                renderizarMatriz(data);
            }
        } catch (e) {
            document.getElementById('loaderMatriz').classList.add('hidden');
            console.error('Error al recargar matriz:', e);
        }
    }

    function cambiarMesRelativo(delta) {
        let mes = parseInt(document.getElementById('selectorMes').value) + delta;
        let anio = parseInt(document.getElementById('selectorAnio').value);

        if (mes < 1) {
            mes = 12;
            anio--;
        } else if (mes > 12) {
            mes = 1;
            anio++;
        }

        document.getElementById('selectorMes').value = mes;
        document.getElementById('selectorAnio').value = anio;
        recargarMatriz();
    }

    /**
     * Renderizado con anchos rígidos y fondos sólidos opacos
     * Col 1: Supervisor (140px, left 0)
     * Col 2: C.I (95px, left 140px)
     * Col 3: Nombres y Apellidos (210px, left 235px, con borde derecho y sombra)
     */
    function renderizarMatriz(data) {
        const thead = document.getElementById('headerMatriz');
        const tbody = document.getElementById('bodyMatriz');
        thead.innerHTML = '';
        tbody.innerHTML = '';

        // Fila 1 de Cabecera: Días de la semana
        const tr1 = document.createElement('tr');
        tr1.className = 'text-white font-black uppercase text-[10px] tracking-wider';

        tr1.innerHTML = `
            <th rowspan="2" style="position: sticky; left: 0px; z-index: 40; width: 140px; min-width: 140px; max-width: 140px; background-color: #0f172a;" class="py-2.5 px-3 text-left border-r border-slate-700">Supervisor</th>
            <th rowspan="2" style="position: sticky; left: 140px; z-index: 40; width: 95px; min-width: 95px; max-width: 95px; background-color: #0f172a;" class="py-2.5 px-2 text-center border-r border-slate-700">C.I</th>
            <th rowspan="2" style="position: sticky; left: 235px; z-index: 40; width: 210px; min-width: 210px; max-width: 210px; background-color: #0f172a; box-shadow: 4px 0 8px -2px rgba(0,0,0,0.5);" class="py-2.5 px-3 text-left border-r-2 border-slate-400">Nombres y Apellidos</th>
            <th rowspan="2" style="background-color: #1e293b; width: 160px; min-width: 160px;" class="py-2.5 px-2 text-left border-r border-slate-700">Correo</th>
            <th rowspan="2" style="background-color: #1e293b; width: 85px; min-width: 85px;" class="py-2.5 px-1 text-center border-r border-slate-700">ID Intercom</th>
            <th rowspan="2" style="background-color: #1e293b; width: 65px; min-width: 65px;" class="py-2.5 px-1 text-center border-r border-slate-700">Rotación</th>
            <th rowspan="2" style="background-color: #1e293b; width: 95px; min-width: 95px;" class="py-2.5 px-1 text-center border-r border-slate-700">Horario</th>
            <th rowspan="2" style="background-color: #1e293b; width: 60px; min-width: 60px;" class="py-2.5 px-1 text-center border-r border-slate-700 text-amber-300" title="Tardanzas en el Mes">T Mes</th>
            <th rowspan="2" style="background-color: #1e293b; width: 85px; min-width: 85px;" class="py-2.5 px-1 text-center border-r border-slate-700">Alertas</th>
        `;

        data.dias_header.forEach(d => {
            const th = document.createElement('th');
            th.style.width = '38px';
            th.style.minWidth = '38px';
            th.className = `py-2 px-1 border-r border-slate-700 ${d.es_fin_semana ? 'bg-slate-800 text-amber-300 font-black' : 'bg-slate-900 text-slate-200'}`;
            th.textContent = d.nombre_dia;
            tr1.appendChild(th);
        });

        // Fila 2 de Cabecera: Números de día (1 nov, 2 nov...)
        const tr2 = document.createElement('tr');
        tr2.className = 'font-bold text-[10px] border-b-2 border-slate-600 text-slate-300';

        const mesAbrev = data.mes_nombre.substr(0, 3).toLowerCase();
        data.dias_header.forEach(d => {
            const th = document.createElement('th');
            th.className = `py-1.5 px-1 border-r border-slate-700 ${d.es_fin_semana ? 'bg-slate-700 text-amber-200' : 'bg-slate-800'}`;
            th.textContent = `${d.dia} ${mesAbrev}`;
            tr2.appendChild(th);
        });

        thead.appendChild(tr1);
        thead.appendChild(tr2);

        // Filas del cuerpo
        if (data.analistas.length === 0) {
            tbody.innerHTML = `<tr><td colspan="${9 + data.dias_header.length}" class="py-12 text-center text-slate-400 font-medium bg-white">No se encontraron analistas para el filtro seleccionado.</td></tr>`;
            return;
        }

        data.analistas.forEach((a, rowIdx) => {
            const tr = document.createElement('tr');
            const bgSolido = (rowIdx % 2 === 0) ? '#ffffff' : '#f8fafc';
            tr.style.backgroundColor = bgSolido;
            tr.className = 'hover:bg-amber-50/40 transition group';

            // Alerta de abandono, escalamiento por tardanzas (T >= 2 / >= 3) y carta de transición
            let alertBadge = '';
            if (a.alerta_abandono) {
                alertBadge += `<span class="px-1.5 py-0.5 rounded bg-rose-600 text-white font-black text-[9px] animate-pulse block mb-0.5" title="3 Faltas continuas. Proceder con Abandono.">🚨 ABANDONO</span>`;
            }
            if (a.conteo_t >= 3) {
                alertBadge += `<span class="px-1.5 py-0.5 rounded bg-red-600 text-white font-black text-[9px] block mb-0.5 shadow-sm" title="3 o más tardanzas acumuladas en el mes. Aplicar amonestación formal.">🔴 AMONEST. T</span>`;
            } else if (a.conteo_t === 2) {
                alertBadge += `<span class="px-1.5 py-0.5 rounded bg-amber-300 text-amber-950 font-black text-[9px] block mb-0.5" title="2 tardanzas en el mes. A 1 tardanza de amonestación.">🟡 2T ALERTA</span>`;
            }
            if (a.en_transicion_ati && !a.carta_transicion_enviada) {
                alertBadge += `<span onclick="confirmarCartaATI(event, ${a.id}, '${escapeJs(a.nombre_completo)}')" class="px-1.5 py-0.5 rounded bg-amber-400 text-slate-950 font-black text-[9px] block cursor-pointer hover:bg-amber-300 shadow-sm" title="Carta de Transición ATI pendiente de envío. Clic para registrar envío.">✉️ CARTA ATI</span>`;
            }
            if (!alertBadge) {
                alertBadge = '<span class="text-slate-400 text-[10px]">-</span>';
            }

            // Semáforo T Mes
            let claseT = 'text-slate-400';
            let titleT = 'Sin tardanzas en el mes';
            if (a.conteo_t >= 3) {
                claseT = 'bg-rose-600 text-white animate-pulse';
                titleT = `🔴 AMONESTACIÓN: ${a.conteo_t} tardanzas acumuladas en el mes (Límite: 3)`;
            } else if (a.conteo_t === 2) {
                claseT = 'bg-amber-400 text-slate-950';
                titleT = '🟡 ALERTA PREVENTIVA: 2 tardanzas (A 1 de amonestación)';
            } else if (a.conteo_t === 1) {
                claseT = 'bg-amber-100 text-amber-900';
                titleT = '1 tardanza en el mes';
            }

            // Transición ATI a Pagos
            let transicionHtml = '';
            if (a.en_transicion_ati) {
                const cartaStatus = a.carta_transicion_enviada ? 
                    `<span class="inline-flex items-center text-[9px] font-bold text-emerald-700 bg-emerald-100 px-1 py-0.2 rounded" title="Carta enviada el ${a.fecha_carta_transicion || ''}">✅ Carta</span>` : 
                    `<button type="button" onclick="confirmarCartaATI(event, ${a.id}, '${escapeJs(a.nombre_completo)}')" class="inline-flex items-center text-[9px] font-black text-rose-800 bg-rose-100 hover:bg-rose-200 px-1 py-0.2 rounded border border-rose-300 animate-pulse cursor-pointer" title="Carta ATI a Pagos Pendiente. Clic para marcar enviada.">✉️ Carta Pendiente</button>`;

                transicionHtml = `
                    <div class="flex items-center space-x-1 mt-0.5">
                        <span class="inline-flex items-center text-[9px] font-bold text-purple-800 bg-purple-100 px-1 py-0.2 rounded" title="Transición ATI a Pagos: Contador de Días">
                            🔄 ATI: Día ${a.dias_transicion || 0}
                        </span>
                        ${cartaStatus}
                    </div>
                `;
            }

            // Acciones rápidas por fila (Ficha PDF, Licencia Rango, Auditoría)
            const mesSel = document.getElementById('selectorMes').value;
            const anioSel = document.getElementById('selectorAnio').value;

            // Primeras 3 columnas fijas + Correo e ID Intercom
            let filaHtml = `
                <td style="position: sticky; left: 0px; z-index: 20; width: 140px; min-width: 140px; max-width: 140px; background-color: ${bgSolido};" 
                    class="py-2 px-3 border-r border-b border-slate-200 font-medium text-slate-700 text-left truncate text-xs">
                    ${escapeHtml(a.supervisor_nombre)}
                </td>

                <td style="position: sticky; left: 140px; z-index: 20; width: 95px; min-width: 95px; max-width: 95px; background-color: ${bgSolido};" 
                    class="py-2 px-2 border-r border-b border-slate-200 font-mono font-bold text-slate-800 text-xs">
                    ${escapeHtml(a.cedula)}
                </td>

                <td style="position: sticky; left: 235px; z-index: 20; width: 210px; min-width: 210px; max-width: 210px; background-color: ${bgSolido}; box-shadow: 4px 0 8px -2px rgba(0,0,0,0.12);" 
                    class="py-1.5 px-3 border-r-2 border-b border-slate-400 font-bold text-slate-900 text-left text-xs">
                    <div>
                        <div class="flex items-center justify-between gap-1">
                            <span class="truncate" title="${escapeHtml(a.nombre_completo)}">${escapeHtml(a.nombre_completo)}</span>
                            <div class="flex items-center space-x-1 shrink-0">
                                ${a.estado === 'Nuevo Ingreso' ? '<span class="text-[9px] bg-amber-200 text-amber-900 px-1 rounded font-bold">NI</span>' : ''}
                                ${a.estado === 'Egreso' ? '<span class="text-[9px] bg-rose-200 text-rose-900 px-1 rounded font-bold">EGR</span>' : ''}
                                <div class="opacity-60 group-hover:opacity-100 flex items-center space-x-0.5 transition">
                                    <button type="button" onclick="abrirModalRangoLicencia(${a.id})" class="p-0.5 text-amber-600 hover:text-amber-800 hover:bg-amber-100 rounded" title="Cargar Reposo / Licencia por rango de fechas">
                                        <i class="fa-solid fa-calendar-plus text-[10px]"></i>
                                    </button>
                                    <a href="ficha_analista.php?id=${a.id}&mes=${mesSel}&anio=${anioSel}" target="_blank" class="p-0.5 text-rose-600 hover:text-rose-800 hover:bg-rose-100 rounded" title="Ver/Imprimir Ficha Individual PDF para RRHH">
                                        <i class="fa-solid fa-file-pdf text-[10px]"></i>
                                    </a>
                                    <button type="button" onclick="abrirModalAuditoria(${a.id})" class="p-0.5 text-slate-500 hover:text-slate-900 hover:bg-slate-200 rounded" title="Ver Historial de Cambios (Auditoría)">
                                        <i class="fa-solid fa-clock-rotate-left text-[10px]"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        ${transicionHtml}
                    </div>
                </td>

                <td class="py-2 px-2 border-r border-b border-slate-200 text-slate-500 lowercase text-[10px] truncate max-w-[160px]" title="${escapeHtml(a.correo || '')}">
                    ${escapeHtml(a.correo || '-')}
                </td>
                <td class="py-2 px-1 border-r border-b border-slate-200 font-mono text-slate-700 text-[10px] text-center font-bold">
                    ${escapeHtml(a.id_intercom || '-')}
                </td>
                <td class="py-2 px-1 border-r border-b border-slate-200 font-bold text-slate-600">${escapeHtml(a.rotacion)}</td>
                <td class="py-2 px-1 border-r border-b border-slate-200 text-slate-600 whitespace-nowrap">${escapeHtml(a.horario)}</td>
                <td id="tCount_${a.id}" class="py-2 px-1 border-r border-b border-slate-200 font-black text-xs ${claseT}" title="${titleT}">${a.conteo_t}</td>
                <td class="py-2 px-1 border-r border-b border-slate-200 text-center">${alertBadge}</td>
            `;

            // Días del mes con celdas de entrada directa editable
            data.dias_header.forEach(d => {
                const as = a.asistencias[d.dia] || { codigo: '', correo_enviado: 1, comentario: '', alerta_correo: false };
                const cod = as.codigo;

                let claseColor = obtenerClaseColor(cod);

                // Indicador de correo pendiente en J o en DL manual (cambio/pago de día)
                let indicadorCorreo = '';
                const tieneCorreoPendiente = (cod === 'J' || (cod === 'DL' && as.es_dl_manual)) && as.correo_enviado === 0;

                if (tieneCorreoPendiente) {
                    const textoAlerta = (cod === 'DL') ? 'ALERTA: Correo pendiente de Cambio/Pago de Día (DL). Clic para confirmar.' : 'ALERTA: Correo pendiente de envío. Clic para confirmar.';
                    indicadorCorreo = `
                        <span onclick="abrirResolverCorreo(event, ${a.id}, '${d.fecha}', '${escapeJs(a.nombre_completo)}', '${cod}')" 
                              class="absolute -top-1 -right-1 w-3.5 h-3.5 rounded-full bg-rose-600 text-white text-[8px] flex items-center justify-center pulse-alert cursor-pointer shadow z-10"
                              title="${textoAlerta}">
                            <i class="fa-solid fa-bell"></i>
                        </span>
                    `;
                }

                filaHtml += `
                    <td class="p-0.5 border-r border-b border-slate-200 align-middle relative" style="width: 38px; min-width: 38px;">
                        <div id="cellBox_${a.id}_${d.dia}" 
                             class="relative w-full h-8 flex items-center justify-center rounded select-none transition ${claseColor}"
                             ondblclick="abrirModalMarcar(${a.id}, '${d.fecha}', '${escapeJs(a.nombre_completo)}', '${cod}', ${as.correo_enviado}, '${escapeJs(as.comentario)}', ${as.es_libre_rotacion ? 'true' : 'false'})"
                             title="${cod} - ${escapeHtml(as.comentario || (as.es_libre_rotacion ? 'Día Libre según rotación' : 'Doble clic para ver notas'))}">
                            
                            <input type="text" 
                                   id="input_${a.id}_${d.dia}"
                                   data-analista-id="${a.id}"
                                   data-analista-nombre="${escapeHtml(a.nombre_completo)}"
                                   data-dia="${d.dia}"
                                   data-fecha="${d.fecha}"
                                   data-row-idx="${rowIdx}"
                                   data-correo-enviado="${as.correo_enviado}"
                                   data-comentario="${escapeHtml(as.comentario || '')}"
                                   data-es-libre-rotacion="${as.es_libre_rotacion ? '1' : '0'}"
                                   value="${cod}"
                                   maxlength="3"
                                   class="cell-input"
                                   onfocus="this.select()"
                                   onkeydown="gestionarTecladoCelda(event, this)"
                                   onchange="gestionarCambioTextoCelda(this)">

                            ${indicadorCorreo}
                        </div>
                    </td>
                `;
            });

            tr.innerHTML = filaHtml;
            tbody.appendChild(tr);
        });
    }

    function obtenerClaseColor(cod) {
        switch (cod) {
            case 'AP': return 'badge-ap';
            case 'DL': return 'badge-dl';
            case 'T': return 'badge-t';
            case 'J': return 'badge-j';
            case 'E': return 'badge-e';
            case 'CAL': return 'badge-cal';
            case 'R': return 'badge-r';
            default: return 'bg-slate-100 text-slate-300';
        }
    }

    /**
     * Gestión del teclado para fluidez tipo hoja de cálculo
     */
    function gestionarTecladoCelda(e, input) {
        const rowIdx = parseInt(input.getAttribute('data-row-idx'));
        const dia = parseInt(input.getAttribute('data-dia'));
        const totalRows = cacheMatriz.analistas.length;

        if (e.key === 'ArrowDown' || e.key === 'Enter') {
            e.preventDefault();
            const nextRow = rowIdx + 1;
            if (nextRow < totalRows) {
                const nextAnalistaId = cacheMatriz.analistas[nextRow].id;
                const nextInput = document.getElementById(`input_${nextAnalistaId}_${dia}`);
                if (nextInput) {
                    nextInput.focus();
                    nextInput.select();
                }
            }
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            const prevRow = rowIdx - 1;
            if (prevRow >= 0) {
                const prevAnalistaId = cacheMatriz.analistas[prevRow].id;
                const prevInput = document.getElementById(`input_${prevAnalistaId}_${dia}`);
                if (prevInput) {
                    prevInput.focus();
                    prevInput.select();
                }
            }
        } else if (e.key === 'ArrowRight' && input.selectionEnd === input.value.length) {
            const nextDia = dia + 1;
            const aId = input.getAttribute('data-analista-id');
            const nextInput = document.getElementById(`input_${aId}_${nextDia}`);
            if (nextInput) {
                nextInput.focus();
                nextInput.select();
            }
        } else if (e.key === 'ArrowLeft' && input.selectionStart === 0) {
            const prevDia = dia - 1;
            const aId = input.getAttribute('data-analista-id');
            const prevInput = document.getElementById(`input_${aId}_${prevDia}`);
            if (prevInput) {
                prevInput.focus();
                prevInput.select();
            }
        }
    }

    /**
     * Lógica de Guardado Rápido al Escribir:
     * Si escribe AP, DL, CAL, R -> Guarda inmediatamente sin modal.
     * Si escribe T, J, E -> Abre inmediatamente el modal para capturar la justificación / correo!
     */
    async function gestionarCambioTextoCelda(input) {
        let val = input.value.trim().toUpperCase();
        const analistaId = input.getAttribute('data-analista-id');
        const fecha = input.getAttribute('data-fecha');
        const dia = input.getAttribute('data-dia');
        const nombre = input.getAttribute('data-analista-nombre');
        const comentarioPrevio = input.getAttribute('data-comentario') || '';
        const correoPrevio = input.getAttribute('data-correo-enviado') || '1';

        // Auto-completar atajos de 1 letra
        if (val === 'A') val = 'AP';
        if (val === 'D') val = 'DL';
        if (val === 'C') val = 'CAL';

        // Códigos válidos
        const codigosValidos = ['AP', 'DL', 'T', 'J', 'E', 'CAL', 'R', ''];
        if (!codigosValidos.includes(val)) {
            Swal.fire({
                icon: 'warning',
                title: 'Código no reconocido',
                text: 'Por favor ingrese uno de los códigos válidos: AP, T, J, E, DL, CAL, R',
                timer: 2000,
                showConfirmButton: false
            });
            input.value = input.getAttribute('data-last-val') || 'AP';
            return;
        }

        input.value = val;

        const esLibreRotacion = input.getAttribute('data-es-libre-rotacion') === '1';

        // Caso 1: T, J o E -> Requieren justificación / correo -> Abrir Modal inmediatamente
        if (val === 'T' || val === 'J' || val === 'E') {
            abrirModalMarcar(analistaId, fecha, nombre, val, correoPrevio, comentarioPrevio, esLibreRotacion);
            return;
        }

        // Caso 1.2: DL manual (cambio de día o pago de día en día laborable) -> Requiere motivo y correo
        if (val === 'DL' && !esLibreRotacion) {
            abrirModalMarcar(analistaId, fecha, nombre, 'DL', correoPrevio, comentarioPrevio, false);
            return;
        }

        // Caso 2: AP, DL (según rotación), CAL, R o vacío -> Guardar al instante por AJAX sin modal
        actualizarEstiloCaja(analistaId, dia, val);
        await guardarAsistenciaSilenciosa(analistaId, fecha, val, 1, val === 'DL' ? 'Día Libre programado según rotación' : '');
    }

    function actualizarEstiloCaja(analistaId, dia, codigo) {
        const box = document.getElementById(`cellBox_${analistaId}_${dia}`);
        if (!box) return;

        // Quitar clases previas
        box.className = `relative w-full h-8 flex items-center justify-center rounded select-none transition ${obtenerClaseColor(codigo)}`;
    }

    async function guardarAsistenciaSilenciosa(analistaId, fecha, codigo, correoEnviado, comentario) {
        const formData = new FormData();
        formData.append('analista_id', analistaId);
        formData.append('fecha', fecha);
        formData.append('codigo', codigo);
        formData.append('correo_enviado', correoEnviado);
        formData.append('comentario', comentario);
        formData.append('origen', 'teclado_rapido');

        mostrarToastRapido(codigo ? `Guardado: ${codigo}` : 'Registro eliminado');

        try {
            const resp = await fetch('api/asistencia.php?action=guardar_asistencia', {
                method: 'POST',
                body: formData
            });
            const res = await resp.json();
            if (res.status !== 'success') {
                showErrorToast(res.message);
            } else if (codigo === '') {
                // Refrescar para actualizar conteo T, alertas o restaurar DL rotacional
                recargarMatriz();
            }
        } catch (e) {
            showErrorToast('Error al guardar asistencia.');
        }
    }

    async function eliminarMarcadoCelda() {
        const analistaId = document.getElementById('marcarAnalistaId').value;
        const fecha = document.getElementById('marcarFecha').value;
        if (!analistaId || !fecha) return;

        const formData = new FormData();
        formData.append('analista_id', analistaId);
        formData.append('fecha', fecha);
        formData.append('origen', 'modal_borrar');

        try {
            const resp = await fetch('api/asistencia.php?action=eliminar_asistencia', {
                method: 'POST',
                body: formData
            });
            const res = await resp.json();
            if (res.status === 'success') {
                cerrarModalMarcar();
                showSuccessToast('Registro eliminado correctamente.');
                recargarMatriz();
            } else {
                showErrorToast(res.message);
            }
        } catch (err) {
            showErrorToast('Error de conexión al eliminar registro.');
        }
    }

    function mostrarToastRapido(texto) {
        const t = document.getElementById('quickSaveToast');
        document.getElementById('quickSaveText').textContent = texto;
        t.classList.remove('hidden');
        clearTimeout(window._toastTimeout);
        window._toastTimeout = setTimeout(() => {
            t.classList.add('hidden');
        }, 1500);
    }

    // Modal de Marcado Completo (Para T, J, E o DL Manual)
    let modalEsLibreRotacion = true;

    function abrirModalMarcar(analistaId, fecha, nombre, codigoActual, correoEnviado, comentario, esLibre = true) {
        modalEsLibreRotacion = (esLibre === true || esLibre === 'true' || esLibre === 1 || esLibre === '1');
        document.getElementById('marcarAnalistaId').value = analistaId;
        document.getElementById('marcarFecha').value = fecha;

        const esDlManual = (codigoActual === 'DL' && !modalEsLibreRotacion);

        if (esDlManual) {
            document.getElementById('modalMarcarTitulo').textContent = `Cambio de Día / Pago de Día: ${nombre}`;
            document.getElementById('modalMarcarSubtitulo').textContent = `Día laborable según rotación - Fecha: ${formatearFechaTexto(fecha)}`;
        } else {
            document.getElementById('modalMarcarTitulo').textContent = `Justificar Novedad: ${nombre}`;
            document.getElementById('modalMarcarSubtitulo').textContent = `Fecha: ${formatearFechaTexto(fecha)}`;
        }
        
        seleccionarCodigo(codigoActual || 'AP');

        if (codigoActual === 'J' || esDlManual) {
            if (correoEnviado == 1) {
                document.getElementById('correoSi').checked = true;
            } else {
                document.getElementById('correoNo').checked = true;
            }
        }

        document.getElementById('marcarComentario').value = comentario || '';
        document.getElementById('modalMarcar').classList.remove('hidden');
        setTimeout(() => {
            document.getElementById('marcarComentario').focus();
        }, 100);
    }

    function cerrarModalMarcar() {
        document.getElementById('modalMarcar').classList.add('hidden');
    }

    function seleccionarCodigo(cod) {
        document.getElementById('marcarCodigo').value = cod;

        document.querySelectorAll('.btn-cod').forEach(btn => {
            if (btn.getAttribute('data-cod') === cod) {
                btn.classList.add('border-slate-900', 'ring-2', 'ring-slate-900', 'scale-105');
            } else {
                btn.classList.remove('border-slate-900', 'ring-2', 'ring-slate-900', 'scale-105');
            }
        });

        const bloqueCorreo = document.getElementById('bloqueCorreo');
        const esDlManual = (cod === 'DL' && !modalEsLibreRotacion);

        if (cod === 'J' || esDlManual) {
            bloqueCorreo.classList.remove('hidden');
        } else {
            bloqueCorreo.classList.add('hidden');
        }

        const labelComentario = document.getElementById('labelComentario');
        const avisoObligatorio = document.getElementById('avisoObligatorio');
        if (cod === 'J' || cod === 'E' || cod === 'T' || esDlManual) {
            labelComentario.innerHTML = `Comentario / Justificación de la novedad <span class="text-rose-600 font-black">* (Obligatorio)</span>`;
            if (esDlManual) {
                avisoObligatorio.textContent = 'Indique si es Cambio de Día o Pago de Día y el motivo. En estos casos también se debe enviar el correo.';
            } else {
                avisoObligatorio.textContent = 'En las que coloquen T, J o E deben dejar un comentario del porqué.';
            }
            avisoObligatorio.className = 'text-[10px] text-rose-600 font-bold block';
        } else {
            labelComentario.textContent = 'Comentario u Observación (Opcional)';
            avisoObligatorio.textContent = 'Opcional.';
            avisoObligatorio.className = 'text-[10px] text-slate-400 block';
        }
    }

    async function guardarMarcadoAsistencia(e) {
        e.preventDefault();
        const analistaId = document.getElementById('marcarAnalistaId').value;
        const fecha = document.getElementById('marcarFecha').value;
        const codigo = document.getElementById('marcarCodigo').value;
        const comentario = document.getElementById('marcarComentario').value.trim();
        const esDlManual = (codigo === 'DL' && !modalEsLibreRotacion);
        const correoEnviado = (codigo === 'J' || esDlManual) ? (document.getElementById('correoSi').checked ? 1 : 0) : 1;

        if ((codigo === 'J' || codigo === 'E' || codigo === 'T' || esDlManual) && !comentario) {
            Swal.fire({
                icon: 'warning',
                title: 'Comentario Requerido',
                text: esDlManual 
                    ? 'Para Cambio de Día o Pago de Día (DL manual) debe indicar el motivo y registrar si envió el correo.' 
                    : 'En las que coloquen T, J o E deben dejar un comentario del porqué la falta o tardanza.',
                confirmButtonColor: '#f59e0b'
            });
            return;
        }

        const formData = new FormData();
        formData.append('analista_id', analistaId);
        formData.append('fecha', fecha);
        formData.append('codigo', codigo);
        formData.append('correo_enviado', correoEnviado);
        formData.append('comentario', comentario);
        formData.append('origen', 'modal');

        try {
            const resp = await fetch('api/asistencia.php?action=guardar_asistencia', {
                method: 'POST',
                body: formData
            });
            const res = await resp.json();

            if (res.status === 'success') {
                cerrarModalMarcar();
                showSuccessToast('Novedad guardada correctamente.');
                await recargarMatriz();

                // Notificación de Escalamiento si acumuló 2 o 3+ Tardanzas ('T')
                if (codigo === 'T' && cacheMatriz && cacheMatriz.analistas) {
                    const analistaAct = cacheMatriz.analistas.find(x => String(x.id) === String(analistaId));
                    if (analistaAct) {
                        if (analistaAct.conteo_t >= 3) {
                            Swal.fire({
                                icon: 'error',
                                title: '⚠️ Escalamiento de Tardanzas (Amonestación)',
                                html: `<strong>${escapeHtml(analistaAct.nombre_completo)}</strong> ha acumulado <span class="font-black text-rose-600">${analistaAct.conteo_t} tardanzas</span> en el mes.<br><br>Según la normativa operativa, corresponde emitir <strong>llamado de atención formal / amonestación</strong>.`,
                                confirmButtonColor: '#e11d48',
                                confirmButtonText: 'Entendido'
                            });
                        } else if (analistaAct.conteo_t === 2) {
                            Swal.fire({
                                icon: 'warning',
                                title: '🟡 Alerta Preventiva de Tardanzas',
                                html: `<strong>${escapeHtml(analistaAct.nombre_completo)}</strong> acumula <strong>2 tardanzas</strong> en el mes.<br>A la próxima tardanza (3) aplicará amonestación formal.`,
                                confirmButtonColor: '#d97706',
                                confirmButtonText: 'Entendido'
                            });
                        }
                    }
                }
            } else {
                showErrorToast(res.message);
            }
        } catch (err) {
            showErrorToast('Error de conexión al guardar.');
        }
    }

    // Modal para resolver correo en J o DL Manual
    function abrirResolverCorreo(event, analistaId, fecha, nombre, cod = 'J') {
        event.stopPropagation();
        analistaPendienteCorreo = analistaId;
        fechaPendienteCorreo = fecha;

        const tipoTexto = (cod === 'DL') 
            ? 'un <strong>Cambio de Día / Pago de Día (DL Manual)</strong>' 
            : 'una falta <strong>Justificada (J)</strong>';

        document.getElementById('resolverCorreoTexto').innerHTML = `
            El analista <strong>${escapeHtml(nombre)}</strong> tiene registrado ${tipoTexto} el día <strong>${formatearFechaTexto(fecha)}</strong>.<br><br>
            ¿Confirmas que ya enviaron el correo correspondiente para retirar la alerta?
        `;
        document.getElementById('modalResolverCorreo').classList.remove('hidden');
    }

    function cerrarModalResolverCorreo() {
        document.getElementById('modalResolverCorreo').classList.add('hidden');
        analistaPendienteCorreo = null;
        fechaPendienteCorreo = null;
    }

    async function confirmarEnvioCorreoDirecto() {
        if (!analistaPendienteCorreo || !fechaPendienteCorreo) return;

        const formData = new FormData();
        formData.append('analista_id', analistaPendienteCorreo);
        formData.append('fecha', fechaPendienteCorreo);
        formData.append('correo_enviado', 1);

        try {
            const resp = await fetch('api/asistencia.php?action=confirmar_correo', {
                method: 'POST',
                body: formData
            });
            const res = await resp.json();

            if (res.status === 'success') {
                cerrarModalResolverCorreo();
                showSuccessToast('Correo confirmado como enviado.');
                recargarMatriz();
            } else {
                showErrorToast(res.message);
            }
        } catch (e) {
            showErrorToast('Error al actualizar.');
        }
    }

    function aplicarFiltrosMatriz() {
        if (!cacheMatriz) return;
        const busq = document.getElementById('filtroTexto').value.toLowerCase().trim();

        if (!busq) {
            renderizarMatriz(cacheMatriz);
            return;
        }

        const copia = JSON.parse(JSON.stringify(cacheMatriz));
        copia.analistas = copia.analistas.filter(a => {
            return (a.nombre_completo && a.nombre_completo.toLowerCase().includes(busq)) ||
                   (a.cedula && a.cedula.toLowerCase().includes(busq)) ||
                   (a.correo && a.correo.toLowerCase().includes(busq)) ||
                   (a.id_intercom && a.id_intercom.toLowerCase().includes(busq)) ||
                   (a.supervisor_nombre && a.supervisor_nombre.toLowerCase().includes(busq));
        });

        renderizarMatriz(copia);
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function escapeJs(text) {
        if (!text) return '';
        return String(text).replace(/'/g, "\\'").replace(/"/g, '\\"');
    }

    function formatearFechaTexto(f) {
        if (!f) return '';
        const partes = f.split('-');
        if (partes.length === 3) {
            return `${partes[2]}/${partes[1]}/${partes[0]}`;
        }
        return f;
    }

    function exportarExcelAsistencia() {
        const mes = document.getElementById('selectorMes').value;
        const anio = document.getElementById('selectorAnio').value;
        const sups = getValoresMultiSelect('ms_supervisor');
        const hors = getValoresMultiSelect('ms_horario');
        const rots = getValoresMultiSelect('ms_rotacion');
        const busq = document.getElementById('filtroTexto').value;

        const params = new URLSearchParams({
            anio: anio,
            mes: mes,
            supervisor_id: sups.join(','),
            horario: hors.join(','),
            rotacion: rots.join(','),
            busqueda: busq
        });

        window.location.href = `api/export_asistencia.php?${params.toString()}`;
    }

    async function confirmarCartaATI(event, analistaId, nombre) {
        if (event) event.stopPropagation();

        const result = await Swal.fire({
            title: '¿Confirmar Carta Enviada?',
            html: `¿Desea registrar como enviada la <strong>carta de transición ATI a Pagos</strong> para <strong>${escapeHtml(nombre)}</strong> con fecha de hoy?`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="fa-solid fa-check mr-1"></i> Sí, Carta Enviada',
            cancelButtonText: 'Cancelar'
        });

        if (result.isConfirmed) {
            try {
                const formData = new FormData();
                formData.append('id', analistaId);
                formData.append('enviada', '1');
                formData.append('fecha_carta', new Date().toISOString().split('T')[0]);

                const resp = await fetch('api/analistas.php?action=confirmar_carta_transicion', {
                    method: 'POST',
                    body: formData
                });
                const res = await resp.json();

                if (res.status === 'success') {
                    showSuccessToast(res.message);
                    recargarMatriz();
                } else {
                    showErrorToast(res.message);
                }
            } catch (e) {
                showErrorToast('Error al confirmar carta.');
            }
        }
    }

    // ====================================================
    // MARCADO DE REPOSOS Y LICENCIAS POR RANGO DE FECHAS
    // ====================================================
    function abrirModalRangoLicencia(analistaId = '') {
        document.getElementById('formRangoLicencia').reset();
        const select = document.getElementById('rangoAnalistaId');
        select.innerHTML = '<option value="">Seleccione un analista...</option>';

        if (cacheMatriz && cacheMatriz.analistas) {
            cacheMatriz.analistas.forEach(a => {
                const opt = document.createElement('option');
                opt.value = a.id;
                opt.textContent = `${a.nombre_completo} (${a.cedula}) - ${a.supervisor_nombre}`;
                select.appendChild(opt);
            });
        }

        if (analistaId) {
            select.value = analistaId;
        }

        const mesSel = String(document.getElementById('selectorMes').value).padStart(2, '0');
        const anioSel = document.getElementById('selectorAnio').value;
        const hoy = new Date();
        const fechaDef = (hoy.getFullYear() == anioSel && (hoy.getMonth() + 1) == parseInt(mesSel))
            ? hoy.toISOString().split('T')[0]
            : `${anioSel}-${mesSel}-01`;

        document.getElementById('rangoFechaInicio').value = fechaDef;
        document.getElementById('rangoFechaFin').value = fechaDef;
        actualizarContadorRango();

        document.getElementById('modalRangoLicencia').classList.remove('hidden');
    }

    function cerrarModalRangoLicencia() {
        document.getElementById('modalRangoLicencia').classList.add('hidden');
    }

    function actualizarContadorRango() {
        const f1 = document.getElementById('rangoFechaInicio').value;
        const f2 = document.getElementById('rangoFechaFin').value;
        const box = document.getElementById('rangoResumenDias');
        const span = box.querySelector('span');

        if (f1 && f2) {
            const d1 = new Date(f1);
            const d2 = new Date(f2);
            if (d2 >= d1) {
                const dias = Math.round((d2 - d1) / (1000 * 60 * 60 * 24)) + 1;
                span.textContent = `Se aplicará el código seleccionado a ${dias} día(s) continuo(s).`;
                box.className = 'text-[11px] font-bold text-amber-800 bg-amber-50 border border-amber-200 px-3 py-1.5 rounded-lg flex items-center';
                box.classList.remove('hidden');
            } else {
                span.textContent = 'La fecha final debe ser igual o posterior a la fecha inicial.';
                box.className = 'text-[11px] font-bold text-rose-800 bg-rose-50 border border-rose-200 px-3 py-1.5 rounded-lg flex items-center';
                box.classList.remove('hidden');
            }
        } else {
            box.classList.add('hidden');
        }
    }

    async function guardarRangoLicencia(e) {
        e.preventDefault();
        const analistaId = document.getElementById('rangoAnalistaId').value;
        const fechaInicio = document.getElementById('rangoFechaInicio').value;
        const fechaFin = document.getElementById('rangoFechaFin').value;
        const codigo = document.getElementById('rangoCodigo').value;
        const tipoLicencia = document.getElementById('rangoTipoLicencia').value;
        const numCertificado = document.getElementById('rangoCertificado').value.trim();
        const correoEnviado = document.getElementById('rangoCorreoEnviado').value;
        const comentario = document.getElementById('rangoComentario').value.trim();

        const formData = new FormData();
        formData.append('analista_id', analistaId);
        formData.append('fecha_inicio', fechaInicio);
        formData.append('fecha_fin', fechaFin);
        formData.append('codigo', codigo);
        formData.append('tipo_licencia', tipoLicencia);
        formData.append('num_certificado', numCertificado);
        formData.append('correo_enviado', correoEnviado);
        formData.append('comentario', comentario);

        try {
            const resp = await fetch('api/asistencia.php?action=guardar_rango_licencia', {
                method: 'POST',
                body: formData
            });
            const res = await resp.json();

            if (res.status === 'success') {
                cerrarModalRangoLicencia();
                Swal.fire({
                    icon: 'success',
                    title: 'Rango Aplicado',
                    text: res.message,
                    confirmButtonColor: '#f59e0b'
                });
                recargarMatriz();
            } else {
                showErrorToast(res.message);
            }
        } catch (err) {
            showErrorToast('Error de conexión al guardar rango.');
        }
    }

    // ====================================================
    // HISTORIAL DE CAMBIOS / AUDITORÍA (AUDIT LOG)
    // ====================================================
    function abrirModalAuditoria(analistaId = '') {
        const select = document.getElementById('auditFiltroAnalista');
        select.innerHTML = '<option value="">Todos los analistas</option>';

        if (cacheMatriz && cacheMatriz.analistas) {
            cacheMatriz.analistas.forEach(a => {
                const opt = document.createElement('option');
                opt.value = a.id;
                opt.textContent = `${a.nombre_completo} (${a.cedula})`;
                select.appendChild(opt);
            });
        }

        select.value = analistaId || '';
        document.getElementById('auditFiltroFecha').value = '';
        document.getElementById('modalAuditoria').classList.remove('hidden');
        cargarAuditoria();
    }

    function cerrarModalAuditoria() {
        document.getElementById('modalAuditoria').classList.add('hidden');
    }

    function limpiarFiltrosAuditoria() {
        document.getElementById('auditFiltroAnalista').value = '';
        document.getElementById('auditFiltroFecha').value = '';
        cargarAuditoria();
    }

    async function cargarAuditoria() {
        const tbody = document.getElementById('tablaAuditoriaBody');
        const info = document.getElementById('auditTotalInfo');
        tbody.innerHTML = '<tr><td colspan="6" class="py-8 text-center text-slate-400"><i class="fa-solid fa-spinner fa-spin mr-2"></i> Cargando historial de auditoría...</td></tr>';

        const analistaId = document.getElementById('auditFiltroAnalista').value;
        const fecha = document.getElementById('auditFiltroFecha').value;
        const mes = document.getElementById('selectorMes').value;
        const anio = document.getElementById('selectorAnio').value;

        const params = new URLSearchParams({
            action: 'get_auditoria',
            mes: mes,
            anio: anio,
            analista_id: analistaId,
            fecha: fecha
        });

        try {
            const resp = await fetch(`api/asistencia.php?${params.toString()}`);
            const res = await resp.json();

            if (res.status === 'success') {
                const lista = res.data || [];
                info.textContent = `Mostrando ${lista.length} registro(s) de auditoría`;

                if (lista.length === 0) {
                    tbody.innerHTML = '<tr><td colspan="6" class="py-8 text-center text-slate-400 font-medium">No hay cambios registrados para el período o filtro seleccionado.</td></tr>';
                    return;
                }

                tbody.innerHTML = '';
                lista.forEach(item => {
                    const codAnt = item.codigo_anterior ? `<span class="px-1.5 py-0.5 rounded text-[10px] font-bold ${obtenerClaseColor(item.codigo_anterior)}">${escapeHtml(item.codigo_anterior)}</span>` : '<span class="text-slate-400 italic text-[10px]">Vacío</span>';
                    const codNue = item.codigo_nuevo ? `<span class="px-1.5 py-0.5 rounded text-[10px] font-bold ${obtenerClaseColor(item.codigo_nuevo)}">${escapeHtml(item.codigo_nuevo)}</span>` : '<span class="text-slate-400 italic text-[10px]">Vacío</span>';

                    const rolBadge = (item.usuario_rol === 'coordinador')
                        ? '<span class="px-1.5 py-0.5 bg-indigo-100 text-indigo-800 rounded text-[9px] font-bold uppercase">Coordinador</span>'
                        : '<span class="px-1.5 py-0.5 bg-slate-100 text-slate-700 rounded text-[9px] font-bold uppercase">Supervisor</span>';

                    const tr = document.createElement('tr');
                    tr.className = 'hover:bg-slate-50';
                    tr.innerHTML = `
                        <td class="py-2 px-3 whitespace-nowrap text-slate-500 font-mono text-[10px]">${escapeHtml(item.fecha_hora_formateada)}</td>
                        <td class="py-2 px-3">
                            <div class="font-bold text-slate-800 text-[11px]">${escapeHtml(item.usuario_nombre)}</div>
                            ${rolBadge}
                        </td>
                        <td class="py-2 px-3">
                            <div class="font-bold text-slate-900">${escapeHtml(item.analista_nombre)}</div>
                            <div class="text-[10px] text-slate-400 font-mono">${escapeHtml(item.cedula)}</div>
                        </td>
                        <td class="py-2 px-3 text-center font-mono font-bold text-slate-700">${escapeHtml(item.fecha_asistencia_formateada)}</td>
                        <td class="py-2 px-3 text-center whitespace-nowrap">
                            ${codAnt} <i class="fa-solid fa-arrow-right text-[10px] text-slate-400 mx-1"></i> ${codNue}
                        </td>
                        <td class="py-2 px-3 text-slate-600 text-[11px] max-w-xs">
                            <div class="font-semibold text-slate-800 truncate" title="${escapeHtml(item.comentario_nuevo || '')}">${escapeHtml(item.comentario_nuevo || '-')}</div>
                            ${item.detalles ? `<div class="text-[10px] text-amber-700 font-medium">${escapeHtml(item.detalles)}</div>` : `<div class="text-[9px] text-slate-400 uppercase">Origen: ${escapeHtml(item.origen || 'sistema')}</div>`}
                        </td>
                    `;
                    tbody.appendChild(tr);
                });
            } else {
                tbody.innerHTML = '<tr><td colspan="6" class="py-8 text-center text-rose-500">Error al consultar auditoría.</td></tr>';
            }
        } catch (err) {
            tbody.innerHTML = '<tr><td colspan="6" class="py-8 text-center text-rose-500">Error de conexión.</td></tr>';
        }
    }

    // Inicializar labels de multi-selects
    actualizarMultiSelect('ms_supervisor', false);
    actualizarMultiSelect('ms_horario', false);
    actualizarMultiSelect('ms_rotacion', false);

    // Inicializar matriz
    recargarMatriz();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
