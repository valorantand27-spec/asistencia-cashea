<?php
/**
 * analistas.php - Gestión y Nómina de Analistas (Imágenes 2 y 3)
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/header.php';

$pdo = getDBConnection();
actualizarEstadosAutomaticos($pdo);

// Cargar Supervisores para selects
$supervisores = $pdo->query("SELECT id, nombre FROM supervisores WHERE activo = 1 ORDER BY nombre ASC")->fetchAll();
?>

<!-- Encabezado de la Sección -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <div class="inline-block bg-yellow-400 text-slate-950 px-3 py-1 font-black text-xs uppercase rounded-md tracking-wider mb-1">
            Nómina Cashea Pagos
        </div>
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Directorio y Registro de Analistas</h1>
        <p class="text-sm text-slate-500">Control de analistas regulares, nuevos ingresos (transición a 30 días continuos), egresos con marcado automático de 'R' y seguimiento de transición ATI a Pagos.</p>
    </div>

    <div class="flex items-center space-x-2">
        <?php if (esAdminOCoordinador($currentRole)): ?>
            <button onclick="abrirModalCargaMasiva()" class="inline-flex items-center px-4 py-2 bg-emerald-600 hover:bg-emerald-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                <i class="fa-solid fa-file-csv mr-2 text-xs"></i> Carga Masiva
            </button>
            <button onclick="abrirModalAnalista()" class="inline-flex items-center px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                <i class="fa-solid fa-user-plus mr-2 text-xs"></i> Registrar Analista
            </button>
        <?php endif; ?>
        <a href="asistencia.php" class="inline-flex items-center px-4 py-2 bg-amber-500 hover:bg-amber-600 text-slate-950 text-sm font-bold rounded-lg shadow-sm transition">
            <i class="fa-solid fa-calendar-check mr-2 text-xs"></i> Ver Asistencia
        </a>
    </div>
</div>

<!-- Filtros de Búsqueda Rápida con Selección Múltiple -->
<div class="bg-white rounded-xl border border-slate-200 shadow-sm p-4 mb-6">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <!-- Búsqueda -->
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Buscar por C.I, Nombre o Correo:</label>
            <div class="relative">
                <i class="fa-solid fa-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-xs"></i>
                <input type="text" id="filtroBusqueda" oninput="filtrarAnalistas()" placeholder="Ej: Genesis, 26159641..." class="w-full pl-8 pr-3 py-1.5 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none">
            </div>
        </div>

        <!-- Supervisor (Selección Múltiple) -->
        <div class="relative dropdown-multiselect" id="ms_ana_supervisor" data-default="Todos los supervisores">
            <label class="block text-xs font-bold text-slate-600 mb-1 flex items-center justify-between">
                <span>Supervisor:</span>
                <span class="text-[10px] text-indigo-600 font-semibold">(Múltiple)</span>
            </label>
            <button type="button" onclick="toggleDropdownMultiAna('ms_ana_supervisor', event)" class="w-full py-1.5 px-3 text-xs border border-slate-300 rounded-lg bg-white flex items-center justify-between hover:border-indigo-400 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition shadow-xs text-left">
                <span class="truncate text-slate-700 font-semibold label-texto">Todos los supervisores</span>
                <div class="flex items-center space-x-1.5 ml-1 shrink-0">
                    <span class="badge-count hidden px-1.5 py-0.2 bg-indigo-600 text-white font-bold text-[10px] rounded-full"></span>
                    <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-200 chevron-icon"></i>
                </div>
            </button>
            <div class="dropdown-panel hidden absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded-xl shadow-2xl z-50 p-2.5 space-y-1 max-h-64 overflow-y-auto custom-scroll">
                <div class="flex items-center justify-between pb-1.5 mb-1 border-b border-slate-100 text-[11px]">
                    <button type="button" onclick="seleccionarTodoMultiAna('ms_ana_supervisor', true)" class="text-indigo-600 hover:text-indigo-800 font-bold">Seleccionar todos</button>
                    <button type="button" onclick="seleccionarTodoMultiAna('ms_ana_supervisor', false)" class="text-slate-400 hover:text-slate-600 font-medium">Limpiar</button>
                </div>
                <?php foreach ($supervisores as $sup): ?>
                    <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-indigo-50/70 cursor-pointer text-xs select-none">
                        <input type="checkbox" value="<?= $sup['id'] ?>" onchange="actualizarMultiSelectAna('ms_ana_supervisor')" class="w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                        <span class="text-slate-800 font-medium"><?= htmlspecialchars($sup['nombre']) ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Estado / Tiempo (Selección Múltiple) -->
        <div class="relative dropdown-multiselect" id="ms_ana_estado" data-default="Todos los estados">
            <label class="block text-xs font-bold text-slate-600 mb-1 flex items-center justify-between">
                <span>Estado (Tiempo):</span>
                <span class="text-[10px] text-indigo-600 font-semibold">(Múltiple)</span>
            </label>
            <button type="button" onclick="toggleDropdownMultiAna('ms_ana_estado', event)" class="w-full py-1.5 px-3 text-xs border border-slate-300 rounded-lg bg-white flex items-center justify-between hover:border-indigo-400 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition shadow-xs text-left">
                <span class="truncate text-slate-700 font-semibold label-texto">Todos los estados</span>
                <div class="flex items-center space-x-1.5 ml-1 shrink-0">
                    <span class="badge-count hidden px-1.5 py-0.2 bg-indigo-600 text-white font-bold text-[10px] rounded-full"></span>
                    <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-200 chevron-icon"></i>
                </div>
            </button>
            <div class="dropdown-panel hidden absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded-xl shadow-2xl z-50 p-2.5 space-y-1 max-h-64 overflow-y-auto custom-scroll">
                <div class="flex items-center justify-between pb-1.5 mb-1 border-b border-slate-100 text-[11px]">
                    <button type="button" onclick="seleccionarTodoMultiAna('ms_ana_estado', true)" class="text-indigo-600 hover:text-indigo-800 font-bold">Seleccionar todos</button>
                    <button type="button" onclick="seleccionarTodoMultiAna('ms_ana_estado', false)" class="text-slate-400 hover:text-slate-600 font-medium">Limpiar</button>
                </div>
                <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-indigo-50/70 cursor-pointer text-xs select-none">
                    <input type="checkbox" value="Regular" onchange="actualizarMultiSelectAna('ms_ana_estado')" class="w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                    <span class="text-slate-800 font-medium">Regular</span>
                </label>
                <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-indigo-50/70 cursor-pointer text-xs select-none">
                    <input type="checkbox" value="Nuevo Ingreso" onchange="actualizarMultiSelectAna('ms_ana_estado')" class="w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                    <span class="text-slate-800 font-medium">Nuevo Ingreso (< 30 días)</span>
                </label>
                <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-indigo-50/70 cursor-pointer text-xs select-none">
                    <input type="checkbox" value="Egreso" onchange="actualizarMultiSelectAna('ms_ana_estado')" class="w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                    <span class="text-slate-800 font-medium">Egreso</span>
                </label>
            </div>
        </div>

        <!-- Horario (Selección Múltiple) -->
        <div class="relative dropdown-multiselect" id="ms_ana_horario" data-default="Todos los horarios">
            <label class="block text-xs font-bold text-slate-600 mb-1 flex items-center justify-between">
                <span>Horario:</span>
                <span class="text-[10px] text-indigo-600 font-semibold">(Múltiple)</span>
            </label>
            <button type="button" onclick="toggleDropdownMultiAna('ms_ana_horario', event)" class="w-full py-1.5 px-3 text-xs border border-slate-300 rounded-lg bg-white flex items-center justify-between hover:border-indigo-400 focus:ring-2 focus:ring-indigo-500 focus:outline-none transition shadow-xs text-left">
                <span class="truncate text-slate-700 font-semibold label-texto">Todos los horarios</span>
                <div class="flex items-center space-x-1.5 ml-1 shrink-0">
                    <span class="badge-count hidden px-1.5 py-0.2 bg-indigo-600 text-white font-bold text-[10px] rounded-full"></span>
                    <i class="fa-solid fa-chevron-down text-[10px] text-slate-400 transition-transform duration-200 chevron-icon"></i>
                </div>
            </button>
            <div class="dropdown-panel hidden absolute left-0 right-0 top-full mt-1 bg-white border border-slate-200 rounded-xl shadow-2xl z-50 p-2.5 space-y-1 max-h-64 overflow-y-auto custom-scroll">
                <div class="flex items-center justify-between pb-1.5 mb-1 border-b border-slate-100 text-[11px]">
                    <button type="button" onclick="seleccionarTodoMultiAna('ms_ana_horario', true)" class="text-indigo-600 hover:text-indigo-800 font-bold">Seleccionar todos</button>
                    <button type="button" onclick="seleccionarTodoMultiAna('ms_ana_horario', false)" class="text-slate-400 hover:text-slate-600 font-medium">Limpiar</button>
                </div>
                <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-indigo-50/70 cursor-pointer text-xs select-none">
                    <input type="checkbox" value="8:00am a 5:00pm" onchange="actualizarMultiSelectAna('ms_ana_horario')" class="w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                    <span class="text-slate-800 font-medium">8:00am a 5:00pm</span>
                </label>
                <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-indigo-50/70 cursor-pointer text-xs select-none">
                    <input type="checkbox" value="9:00am a 6:00pm" onchange="actualizarMultiSelectAna('ms_ana_horario')" class="w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                    <span class="text-slate-800 font-medium">9:00am a 6:00pm</span>
                </label>
                <label class="flex items-center space-x-2 p-1.5 rounded-lg hover:bg-indigo-50/70 cursor-pointer text-xs select-none">
                    <input type="checkbox" value="1:00pm a 10:00pm" onchange="actualizarMultiSelectAna('ms_ana_horario')" class="w-4 h-4 text-indigo-600 rounded border-slate-300 focus:ring-indigo-500">
                    <span class="text-slate-800 font-medium">1:00pm a 10:00pm</span>
                </label>
            </div>
        </div>

        <!-- Transición ATI -->
        <div>
            <label class="block text-xs font-bold text-slate-600 mb-1">Transición ATI a Pagos:</label>
            <select id="filtroTransicion" onchange="filtrarAnalistas()" class="w-full py-1.5 px-3 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                <option value="">Todas las transiciones</option>
                <option value="1">En Transición ATI</option>
                <option value="carta_pendiente">Carta ATI Pendiente</option>
                <option value="carta_enviada">Carta ATI Enviada</option>
            </select>
        </div>
    </div>
</div>

<!-- Barra de Encabezado Amarilla Estilo Imagen 2 y 3 -->
<div class="bg-amber-400 text-slate-950 font-black text-center py-2 px-4 rounded-t-xl text-base tracking-wide shadow-sm flex items-center justify-between">
    <span>Asistencia Cashea (Pagos) - Listado General de Analistas</span>
    <span id="badgeContador" class="text-xs bg-slate-900 text-white px-2.5 py-0.5 rounded-full font-bold">Cargando...</span>
</div>

<!-- Tabla de Analistas (Imágenes 2 y 3) -->
<div class="bg-white rounded-b-xl border border-slate-200 shadow-sm overflow-hidden mb-8">
    <div class="overflow-x-auto custom-scroll">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-black text-white font-bold uppercase text-[11px] tracking-wider">
                    <th class="py-2.5 px-3 text-center w-10">N°</th>
                    <th class="py-2.5 px-3">Supervisor</th>
                    <th class="py-2.5 px-3">C.I</th>
                    <th class="py-2.5 px-3">Nombres</th>
                    <th class="py-2.5 px-3">Apellidos</th>
                    <th class="py-2.5 px-3">Correo</th>
                    <th class="py-2.5 px-3">ID Intercom</th>
                    <th class="py-2.5 px-3">Antigüedad</th>
                    <th class="py-2.5 px-3 text-center">Tiempo</th>
                    <th class="py-2.5 px-3 text-center">Transición ATI</th>
                    <th class="py-2.5 px-3 text-center">Rotación</th>
                    <th class="py-2.5 px-3">Horario</th>
                    <th class="py-2.5 px-3">Fecha Ingreso</th>
                    <th class="py-2.5 px-3">Fecha Culminación</th>
                    <th class="py-2.5 px-3 text-center">Acciones</th>
                </tr>
            </thead>
            <tbody id="tablaAnalistasBody" class="divide-y divide-slate-200">
                <!-- Se llena dinámicamente con JavaScript -->
            </tbody>
        </table>
    </div>
</div>

<!-- Modal para Registrar / Editar Analista -->
<div id="modalAnalista" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
        <div class="p-6 border-b border-slate-100 flex items-center justify-between">
            <h3 id="modalAnalistaTitulo" class="text-lg font-bold text-slate-900">Registrar Analista</h3>
            <button onclick="cerrarModalAnalista()" class="text-slate-400 hover:text-slate-600 text-lg">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <form id="formAnalista" onsubmit="guardarAnalista(event)" class="p-6 space-y-4">
            <input type="hidden" id="analistaId" name="id" value="">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Cédula de Identidad (C.I) *</label>
                    <input type="text" id="campoCedula" name="cedula" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none" placeholder="Ej: 26159641">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Supervisor Asignado *</label>
                    <select id="campoSupervisor" name="supervisor_id" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        <option value="">Seleccione un supervisor...</option>
                        <?php foreach ($supervisores as $sup): ?>
                            <option value="<?= $sup['id'] ?>"><?= htmlspecialchars($sup['nombre']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nombres *</label>
                    <input type="text" id="campoNombres" name="nombres" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg uppercase focus:ring-2 focus:ring-indigo-500 focus:outline-none" placeholder="Ej: GENESIS YUBISAY">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Apellidos *</label>
                    <input type="text" id="campoApellidos" name="apellidos" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg uppercase focus:ring-2 focus:ring-indigo-500 focus:outline-none" placeholder="Ej: CELIS RUIZ">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Correo Electrónico</label>
                    <input type="email" id="campoCorreo" name="correo" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none" placeholder="ejemplo@cashea.app">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ID Intercom</label>
                    <input type="text" id="campoIntercom" name="id_intercom" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none" placeholder="Ej: 8993910">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Rotación (Días) *</label>
                    <select id="campoRotacion" name="rotacion" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        <option value="L - V">L - V (Lunes a Viernes)</option>
                        <option value="M - S">M - S (Martes a Sábado)</option>
                        <option value="J - L">J - L (Jueves a Lunes)</option>
                        <option value="V - M">V - M (Viernes a Martes)</option>
                        <option value="M - D">M - D (Miércoles a Domingo)</option>
                        <option value="D - J">D - J (Domingo a Jueves)</option>
                        <option value="S - M">S - M (Sábado a Miércoles)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Horario del Turno *</label>
                    <select id="campoHorario" name="horario" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        <option value="8:00am a 5:00pm">8:00am a 5:00pm</option>
                        <option value="9:00am a 6:00pm">9:00am a 6:00pm</option>
                        <option value="1:00pm a 10:00pm">1:00pm a 10:00pm</option>
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Fecha de Ingreso *</label>
                    <input type="date" id="campoFechaIngreso" name="fecha_ingreso" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Fecha Culminación</label>
                    <input type="date" id="campoFechaCulminacion" name="fecha_culminacion" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Tiempo / Estado *</label>
                    <select id="campoEstado" name="estado" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        <option value="Nuevo Ingreso">Nuevo Ingreso</option>
                        <option value="Regular">Regular</option>
                        <option value="Egreso">Egreso</option>
                    </select>
                    <span class="text-[10px] text-slate-400 mt-1 block">Si tiene >= 30 días continuos pasará a Regular automáticamente.</span>
                </div>
            </div>

            <!-- Bloque de Transición ATI a Pagos -->
            <div class="bg-purple-50/70 border border-purple-200 rounded-xl p-3.5 space-y-3">
                <div class="flex items-center justify-between">
                    <label class="flex items-center space-x-2 cursor-pointer">
                        <input type="checkbox" id="campoEnTransicionAti" name="en_transicion_ati" value="1" onchange="toggleBloqueTransicion()" class="w-4 h-4 text-purple-600 rounded border-slate-300 focus:ring-purple-500">
                        <span class="text-xs font-bold text-purple-950">Analista en Proceso de Transición de ATI a Pagos</span>
                    </label>
                    <span id="badgeDiasTransicionModal" class="hidden text-[10px] font-black bg-purple-200 text-purple-900 px-2 py-0.5 rounded-full">
                        Días: 0
                    </span>
                </div>

                <div id="bloqueCamposTransicion" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-purple-100">
                    <div>
                        <label class="block text-xs font-bold text-purple-900 mb-1">Fecha Inicio de Transición</label>
                        <input type="date" id="campoFechaInicioTransicion" name="fecha_inicio_transicion" onchange="actualizarContadorModalTransicion()" class="w-full px-3 py-1.5 text-xs border border-purple-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:outline-none bg-white">
                        <span class="text-[10px] text-purple-600 block mt-0.5">Por defecto toma la fecha de ingreso.</span>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-purple-900 mb-1">Carta de Cambio de Transición</label>
                        <div class="space-y-1.5">
                            <label class="flex items-center space-x-2 cursor-pointer mt-1">
                                <input type="checkbox" id="campoCartaTransicionEnviada" name="carta_transicion_enviada" value="1" onchange="toggleFechaCarta()" class="w-4 h-4 text-emerald-600 rounded border-slate-300 focus:ring-emerald-500">
                                <span class="text-xs font-medium text-slate-800">¿Carta enviada a Pagos?</span>
                            </label>
                            <input type="date" id="campoFechaCartaTransicion" name="fecha_carta_transicion" class="hidden w-full px-3 py-1.5 text-xs border border-purple-300 rounded-lg focus:ring-2 focus:ring-purple-500 focus:outline-none bg-white">
                        </div>
                    </div>
                </div>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-2">
                <button type="button" onclick="cerrarModalAnalista()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition">Cancelar</button>
                <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg shadow-sm transition">Guardar Analista</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal para Marcar Egreso con Auto-Relleno 'R' -->
<div id="modalEgreso" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-md w-full p-6">
        <div class="flex items-center space-x-3 text-rose-600 mb-4">
            <div class="w-10 h-10 rounded-full bg-rose-100 flex items-center justify-center text-xl">
                <i class="fa-solid fa-user-xmark"></i>
            </div>
            <div>
                <h3 class="text-base font-bold text-slate-900">Registrar Egreso de Analista</h3>
                <p class="text-xs text-slate-500">Se marcará 'R' en todos los días restantes del mes</p>
            </div>
        </div>

        <p class="text-xs text-slate-600 mb-4 bg-rose-50 border border-rose-200 p-3 rounded-lg">
            ¿Está seguro de pasar a egreso a <strong id="egresoNombreAnalista"></strong>?
            El sistema colocará automáticamente el código <strong>'R'</strong> en todos los días restantes del mes en la matriz de asistencia.
        </p>

        <form id="formEgreso" onsubmit="ejecutarEgreso(event)" class="space-y-3">
            <input type="hidden" id="egresoAnalistaId" value="">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Fecha de Egreso / Retiro *</label>
                <input type="date" id="egresoFecha" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-rose-500 focus:outline-none" value="<?= date('Y-m-d') ?>">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Motivo del Egreso *</label>
                <select id="egresoMotivo" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-rose-500 focus:outline-none">
                    <option value="Renuncia Voluntaria">Renuncia Voluntaria</option>
                    <option value="Abandono de Trabajo">Abandono de Trabajo</option>
                    <option value="Culminación de Contrato">Culminación de Contrato</option>
                    <option value="Despido Justificado">Despido Justificado</option>
                    <option value="Otro">Otro</option>
                </select>
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-2">
                <button type="button" onclick="cerrarModalEgreso()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg">Cancelar</button>
                <button type="submit" class="px-5 py-2 bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold rounded-lg shadow-sm">Confirmar Egreso</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal para Carga Masiva de Analistas (CSV o Copiar/Pegar de Excel) -->
<div id="modalCargaMasiva" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-xl max-w-4xl w-full max-h-[92vh] flex flex-col overflow-hidden">
        <div class="p-5 border-b border-slate-200 flex items-center justify-between bg-slate-50">
            <div class="flex items-center space-x-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-lg shadow-sm">
                    <i class="fa-solid fa-file-import"></i>
                </div>
                <div>
                    <h3 class="text-base font-black text-slate-900">Carga Masiva de Nómina de Analistas</h3>
                    <p class="text-xs text-slate-500">Cargue listas de analistas desde un archivo CSV o pegue directamente los datos de Excel.</p>
                </div>
            </div>
            <div class="flex items-center space-x-2">
                <a href="api/analistas.php?action=descargar_plantilla" class="inline-flex items-center px-3 py-1.5 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-bold rounded-lg shadow-sm transition space-x-1.5" title="Descargar plantilla CSV oficial con formato compatible con Excel">
                    <i class="fa-solid fa-download text-emerald-600"></i>
                    <span>Descargar Plantilla CSV</span>
                </a>
                <button onclick="cerrarModalCargaMasiva()" class="text-slate-400 hover:text-slate-600 text-lg p-1">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>
        </div>

        <div class="p-6 overflow-y-auto space-y-4 flex-1">
            <!-- Pestañas de modo -->
            <div class="flex border-b border-slate-200 space-x-4">
                <button type="button" id="tabPegarBtn" onclick="cambiarTabCarga('pegar')" class="pb-2 text-xs font-bold border-b-2 border-emerald-600 text-emerald-700">
                    <i class="fa-solid fa-paste mr-1"></i> Pegar directamente desde Excel
                </button>
                <button type="button" id="tabArchivoBtn" onclick="cambiarTabCarga('archivo')" class="pb-2 text-xs font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-700">
                    <i class="fa-solid fa-file-arrow-up mr-1"></i> Subir Archivo (.csv / .txt)
                </button>
            </div>

            <!-- Panel Pegar -->
            <div id="panelPegar" class="space-y-2">
                <label class="block text-xs font-bold text-slate-700">
                    Copie las filas y columnas desde Excel (Ctrl+C) y péguelas aquí:
                </label>
                <textarea id="textoCargaMasiva" rows="8" class="w-full p-3 text-xs font-mono border border-slate-300 rounded-xl focus:ring-2 focus:ring-emerald-500 focus:outline-none" placeholder="Supervisor&#9;Cedula&#9;Nombres&#9;Apellidos&#9;Correo&#9;ID_Intercom&#9;Rotacion&#9;Horario&#9;Fecha_Ingreso&#9;Fecha_Culminacion&#9;Transicion_ATI&#9;Carta_Enviada
Yamileth Garrido&#9;26159641&#9;GENESIS YUBISAY&#9;CELIS RUIZ&#9;genesiscelis@cashea.app&#9;8993910&#9;L - V&#9;9:00am a 6:00pm&#9;2026-11-01&#9;2027-05-05&#9;SI&#9;NO"></textarea>
                <p class="text-[11px] text-slate-500 flex items-center">
                    <i class="fa-solid fa-circle-info text-amber-500 mr-1.5"></i>
                    Soporta tabulaciones de Excel, coma o punto y coma. Si el supervisor no existe en la base de datos, se creará automáticamente.
                </p>
            </div>

            <!-- Panel Archivo -->
            <div id="panelArchivo" class="hidden space-y-2">
                <label class="block text-xs font-bold text-slate-700">Seleccionar archivo CSV exportado desde Excel:</label>
                <input type="file" id="archivoCsvInput" accept=".csv, .txt" class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 border border-slate-300 rounded-xl p-2 cursor-pointer">
            </div>

            <!-- Botón Previsualizar -->
            <div class="flex items-center justify-between pt-2">
                <button type="button" onclick="previsualizarCargaMasiva()" class="inline-flex items-center px-4 py-2 bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold rounded-lg transition space-x-1.5 shadow-sm">
                    <i class="fa-solid fa-eye"></i>
                    <span>Previsualizar y Validar</span>
                </button>
                <span id="previewConteo" class="text-xs font-bold text-slate-600"></span>
            </div>

            <!-- Tabla de Previsualización -->
            <div id="contenedorPreview" class="hidden border border-slate-200 rounded-xl overflow-hidden">
                <div class="max-h-56 overflow-y-auto">
                    <table class="w-full text-left border-collapse text-[11px]">
                        <thead class="bg-slate-100 text-slate-700 font-bold sticky top-0 border-b border-slate-200">
                            <tr>
                                <th class="py-1.5 px-2">C.I</th>
                                <th class="py-1.5 px-2">Nombre Completo</th>
                                <th class="py-1.5 px-2">Supervisor</th>
                                <th class="py-1.5 px-2">Rotación</th>
                                <th class="py-1.5 px-2">Horario</th>
                                <th class="py-1.5 px-2">Ingreso</th>
                                <th class="py-1.5 px-2 text-center">ATI</th>
                                <th class="py-1.5 px-2 text-center">Carta</th>
                            </tr>
                        </thead>
                        <tbody id="tablaPreviewBody" class="divide-y divide-slate-100">
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Alerta de resultados -->
            <div id="resultadoCargaBox" class="hidden p-3 rounded-xl text-xs font-medium"></div>
        </div>

        <div class="p-4 border-t border-slate-200 bg-slate-50 flex items-center justify-end space-x-2">
            <button type="button" onclick="cerrarModalCargaMasiva()" class="px-4 py-2 bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 text-xs font-semibold rounded-lg">Cerrar</button>
            <button type="button" id="btnConfirmarCarga" onclick="ejecutarCargaMasiva()" disabled class="px-5 py-2 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-xs font-bold rounded-lg shadow-sm transition flex items-center space-x-1.5">
                <i class="fa-solid fa-cloud-arrow-up"></i>
                <span>Confirmar e Importar Nómina</span>
            </button>
        </div>
    </div>
</div>

<script>
    let analistasCache = [];
    const esCoordinador = <?= esAdminOCoordinador($currentRole) ? 'true' : 'false' ?>;

    async function cargarAnalistas() {
        try {
            const resp = await fetch('api/analistas.php?action=list');
            const data = await resp.json();
            if (data.status === 'success') {
                analistasCache = data.data;
                renderizarTablaAnalistas(analistasCache);
            }
        } catch (e) {
            console.error('Error al cargar analistas:', e);
        }
    }

    function renderizarTablaAnalistas(lista) {
        const tbody = document.getElementById('tablaAnalistasBody');
        const badgeContador = document.getElementById('badgeContador');
        tbody.innerHTML = '';

        badgeContador.textContent = `${lista.length} Analistas`;

        if (lista.length === 0) {
            tbody.innerHTML = `<tr><td colspan="15" class="text-center py-8 text-slate-400">No se encontraron analistas con los filtros seleccionados.</td></tr>`;
            return;
        }

        lista.forEach((a, idx) => {
            let badgeTiempo = '';
            if (a.estado === 'Regular') {
                badgeTiempo = '<span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">Regular</span>';
            } else if (a.estado === 'Nuevo Ingreso') {
                badgeTiempo = '<span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200">Nuevo Ingreso</span>';
            } else {
                badgeTiempo = '<span class="px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-800 border border-rose-200">Egreso</span>';
            }

            // Transición ATI a Pagos
            let badgeTransicion = '<span class="text-slate-400 text-[11px]">-</span>';
            if (parseInt(a.en_transicion_ati || 0) === 1) {
                const diasTrans = a.dias_transicion || 0;
                let cartaBtn = '';
                if (parseInt(a.carta_transicion_enviada || 0) === 1) {
                    cartaBtn = `<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-300" title="Carta enviada el ${a.fecha_carta_transicion || ''}">✅ Carta OK</span>`;
                } else if (esCoordinador) {
                    cartaBtn = `<button onclick="confirmarCartaATI(${a.id}, '${escapeJs(a.nombres + ' ' + a.apellidos)}')" class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold bg-amber-200 hover:bg-amber-300 text-amber-900 border border-amber-400 animate-pulse cursor-pointer shadow-xs" title="Clic para marcar carta de transición enviada">✉️ Pendiente</button>`;
                } else {
                    cartaBtn = `<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[9px] font-bold bg-rose-100 text-rose-800 border border-rose-300">✉️ Pendiente</span>`;
                }

                badgeTransicion = `
                    <div class="flex flex-col items-center space-y-1">
                        <span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-900 border border-purple-200" title="Contador de tiempo en transición">
                            🔄 Día ${diasTrans}
                        </span>
                        ${cartaBtn}
                    </div>
                `;
            }

            const tr = document.createElement('tr');
            tr.className = 'hover:bg-slate-50 transition ' + (a.estado === 'Egreso' ? 'bg-rose-50/40 text-slate-400' : '');

            const mesActual = <?= date('n') ?>;
            const anioActual = <?= date('Y') ?>;

            let accionesHtml = `
                <td class="py-2.5 px-3 text-center whitespace-nowrap">
                    <a href="ficha_analista.php?id=${a.id}&mes=${mesActual}&anio=${anioActual}" target="_blank" class="p-1.5 text-rose-600 hover:text-rose-800 rounded hover:bg-rose-50 mr-1" title="Imprimir / PDF Ficha Individual RRHH">
                        <i class="fa-solid fa-file-pdf"></i>
                    </a>
                    ${esCoordinador ? `
                        <button onclick="editarAnalista(${a.id})" class="p-1.5 text-indigo-600 hover:text-indigo-800 rounded hover:bg-indigo-50 mr-1" title="Editar">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </button>
                        ${a.estado !== 'Egreso' ? `
                            <button onclick="solicitarEgreso(${a.id}, '${escapeJs(a.nombres + ' ' + a.apellidos)}')" class="p-1.5 text-rose-600 hover:text-rose-800 rounded hover:bg-rose-50" title="Marcar Egreso (Rellenar R)">
                                <i class="fa-solid fa-user-xmark"></i>
                            </button>
                        ` : ''}
                    ` : ''}
                </td>
            `;

            tr.innerHTML = `
                <td class="py-2.5 px-3 text-center font-bold text-slate-500">${idx + 1}</td>
                <td class="py-2.5 px-3 font-semibold text-slate-800">${escapeHtml(a.supervisor_nombre || 'Sin Asignar')}</td>
                <td class="py-2.5 px-3 font-mono font-bold text-slate-900">${escapeHtml(a.cedula)}</td>
                <td class="py-2.5 px-3 font-medium text-slate-800">${escapeHtml(a.nombres)}</td>
                <td class="py-2.5 px-3 font-medium text-slate-800">${escapeHtml(a.apellidos)}</td>
                <td class="py-2.5 px-3 text-slate-500 lowercase">${escapeHtml(a.correo || '-')}</td>
                <td class="py-2.5 px-3 font-mono text-slate-600">${escapeHtml(a.id_intercom || '-')}</td>
                <td class="py-2.5 px-3 text-slate-700 whitespace-nowrap">${escapeHtml(a.antiguedad)}</td>
                <td class="py-2.5 px-3 text-center">${badgeTiempo}</td>
                <td class="py-2.5 px-3 text-center">${badgeTransicion}</td>
                <td class="py-2.5 px-3 text-center font-bold text-slate-700">${escapeHtml(a.rotacion)}</td>
                <td class="py-2.5 px-3 text-slate-700 whitespace-nowrap">${escapeHtml(a.horario)}</td>
                <td class="py-2.5 px-3 text-slate-600">${formatearFecha(a.fecha_ingreso)}</td>
                <td class="py-2.5 px-3 text-slate-600">${formatearFecha(a.fecha_culminacion)}</td>
                ${accionesHtml}
            `;
            tbody.appendChild(tr);
        });
    }

    // Helpers de Selección Múltiple para Analistas
    function getValoresMultiSelectAna(idContainer) {
        const container = document.getElementById(idContainer);
        if (!container) return [];
        const checked = container.querySelectorAll('.dropdown-panel input[type="checkbox"]:checked');
        return Array.from(checked).map(cb => cb.value);
    }

    function toggleDropdownMultiAna(idContainer, event) {
        if (event) event.stopPropagation();
        const container = document.getElementById(idContainer);
        if (!container) return;
        const panel = container.querySelector('.dropdown-panel');
        const chevron = container.querySelector('.chevron-icon');
        const isHidden = panel.classList.contains('hidden');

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

    function actualizarMultiSelectAna(idContainer, triggerFilter = true) {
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

        if (triggerFilter) {
            filtrarAnalistas();
        }
    }

    function seleccionarTodoMultiAna(idContainer, selectAll) {
        const container = document.getElementById(idContainer);
        if (!container) return;
        const checkboxes = container.querySelectorAll('.dropdown-panel input[type="checkbox"]');
        checkboxes.forEach(cb => {
            cb.checked = selectAll;
        });
        actualizarMultiSelectAna(idContainer, true);
    }

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.dropdown-multiselect')) {
            document.querySelectorAll('.dropdown-multiselect .dropdown-panel').forEach(p => p.classList.add('hidden'));
            document.querySelectorAll('.dropdown-multiselect .chevron-icon').forEach(c => c.classList.remove('rotate-180'));
        }
    });

    function filtrarAnalistas() {
        const busq = document.getElementById('filtroBusqueda').value.toLowerCase().trim();
        const sups = getValoresMultiSelectAna('ms_ana_supervisor');
        const ests = getValoresMultiSelectAna('ms_ana_estado');
        const hors = getValoresMultiSelectAna('ms_ana_horario');
        const trans = document.getElementById('filtroTransicion').value;

        const filtrados = analistasCache.filter(a => {
            const coincideBusq = !busq || 
                (a.nombres && a.nombres.toLowerCase().includes(busq)) ||
                (a.apellidos && a.apellidos.toLowerCase().includes(busq)) ||
                (a.cedula && a.cedula.toLowerCase().includes(busq)) ||
                (a.correo && a.correo.toLowerCase().includes(busq)) ||
                (a.id_intercom && a.id_intercom.toLowerCase().includes(busq));

            const coincideSup = !sups.length || sups.includes(String(a.supervisor_id));
            const coincideEst = !ests.length || ests.includes(a.estado);
            const coincideHor = !hors.length || hors.includes(a.horario);

            let coincideTrans = true;
            if (trans === '1') {
                coincideTrans = parseInt(a.en_transicion_ati || 0) === 1;
            } else if (trans === 'carta_pendiente') {
                coincideTrans = parseInt(a.en_transicion_ati || 0) === 1 && parseInt(a.carta_transicion_enviada || 0) === 0;
            } else if (trans === 'carta_enviada') {
                coincideTrans = parseInt(a.en_transicion_ati || 0) === 1 && parseInt(a.carta_transicion_enviada || 0) === 1;
            }

            return coincideBusq && coincideSup && coincideEst && coincideHor && coincideTrans;
        });

        renderizarTablaAnalistas(filtrados);
    }

    function toggleBloqueTransicion() {
        const check = document.getElementById('campoEnTransicionAti').checked;
        const bloque = document.getElementById('bloqueCamposTransicion');
        const badge = document.getElementById('badgeDiasTransicionModal');

        if (check) {
            bloque.classList.remove('hidden');
            badge.classList.remove('hidden');
            if (!document.getElementById('campoFechaInicioTransicion').value) {
                document.getElementById('campoFechaInicioTransicion').value = document.getElementById('campoFechaIngreso').value || new Date().toISOString().split('T')[0];
            }
            actualizarContadorModalTransicion();
        } else {
            bloque.classList.add('hidden');
            badge.classList.add('hidden');
        }
    }

    function toggleFechaCarta() {
        const check = document.getElementById('campoCartaTransicionEnviada').checked;
        const inputFecha = document.getElementById('campoFechaCartaTransicion');
        if (check) {
            inputFecha.classList.remove('hidden');
            if (!inputFecha.value) {
                inputFecha.value = new Date().toISOString().split('T')[0];
            }
        } else {
            inputFecha.classList.add('hidden');
            inputFecha.value = '';
        }
    }

    function actualizarContadorModalTransicion() {
        const fechaIni = document.getElementById('campoFechaInicioTransicion').value;
        const badge = document.getElementById('badgeDiasTransicionModal');
        if (fechaIni) {
            const ini = new Date(fechaIni);
            const hoy = new Date();
            const diffTime = hoy - ini;
            const diffDays = Math.max(0, Math.floor(diffTime / (1000 * 60 * 60 * 24)));
            badge.textContent = `Días en transición: ${diffDays} días`;
        } else {
            badge.textContent = `Días: 0`;
        }
    }

    function abrirModalAnalista() {
        document.getElementById('formAnalista').reset();
        document.getElementById('analistaId').value = '';
        document.getElementById('modalAnalistaTitulo').textContent = 'Registrar Nuevo Analista';
        document.getElementById('campoFechaIngreso').value = new Date().toISOString().split('T')[0];
        document.getElementById('campoEnTransicionAti').checked = false;
        toggleBloqueTransicion();
        document.getElementById('campoFechaInicioTransicion').value = '';
        document.getElementById('campoCartaTransicionEnviada').checked = false;
        toggleFechaCarta();
        document.getElementById('campoFechaCartaTransicion').value = '';
        document.getElementById('modalAnalista').classList.remove('hidden');
    }

    function cerrarModalAnalista() {
        document.getElementById('modalAnalista').classList.add('hidden');
    }

    function editarAnalista(id) {
        const a = analistasCache.find(item => item.id == id);
        if (!a) return;

        document.getElementById('analistaId').value = a.id;
        document.getElementById('modalAnalistaTitulo').textContent = `Editar Analista: ${a.nombres} ${a.apellidos}`;
        document.getElementById('campoCedula').value = a.cedula;
        document.getElementById('campoSupervisor').value = a.supervisor_id || '';
        document.getElementById('campoNombres').value = a.nombres;
        document.getElementById('campoApellidos').value = a.apellidos;
        document.getElementById('campoCorreo').value = a.correo || '';
        document.getElementById('campoIntercom').value = a.id_intercom || '';
        document.getElementById('campoRotacion').value = a.rotacion;
        document.getElementById('campoHorario').value = a.horario;
        document.getElementById('campoFechaIngreso').value = a.fecha_ingreso;
        document.getElementById('campoFechaCulminacion').value = a.fecha_culminacion || '';
        document.getElementById('campoEstado').value = a.estado;

        // Transición ATI
        const enTrans = parseInt(a.en_transicion_ati || 0) === 1;
        document.getElementById('campoEnTransicionAti').checked = enTrans;
        toggleBloqueTransicion();
        document.getElementById('campoFechaInicioTransicion').value = a.fecha_inicio_transicion || a.fecha_ingreso || '';
        
        const cartaEnv = parseInt(a.carta_transicion_enviada || 0) === 1;
        document.getElementById('campoCartaTransicionEnviada').checked = cartaEnv;
        toggleFechaCarta();
        document.getElementById('campoFechaCartaTransicion').value = a.fecha_carta_transicion || '';
        actualizarContadorModalTransicion();

        document.getElementById('modalAnalista').classList.remove('hidden');
    }

    async function confirmarCartaATI(id, nombre) {
        const result = await Swal.fire({
            title: '¿Confirmar Carta Enviada?',
            html: `¿Registrar como enviada la carta de cambio de <strong>transición de ATI a Pagos</strong> para <strong>${escapeHtml(nombre)}</strong>?`,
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
                formData.append('id', id);
                formData.append('enviada', '1');
                formData.append('fecha_carta', new Date().toISOString().split('T')[0]);

                const resp = await fetch('api/analistas.php?action=confirmar_carta_transicion', {
                    method: 'POST',
                    body: formData
                });
                const res = await resp.json();

                if (res.status === 'success') {
                    showSuccessToast(res.message);
                    cargarAnalistas();
                } else {
                    showErrorToast(res.message);
                }
            } catch (err) {
                showErrorToast('Error al confirmar carta.');
            }
        }
    }

    async function guardarAnalista(e) {
        e.preventDefault();
        const id = document.getElementById('analistaId').value;
        const formData = new FormData(document.getElementById('formAnalista'));
        const action = id ? 'update' : 'create';

        try {
            const resp = await fetch(`api/analistas.php?action=${action}`, {
                method: 'POST',
                body: formData
            });
            const res = await resp.json();

            if (res.status === 'success') {
                showSuccessToast(res.message);
                cerrarModalAnalista();
                cargarAnalistas();
            } else {
                showErrorToast(res.message);
            }
        } catch (err) {
            showErrorToast('Error al procesar la solicitud.');
        }
    }

    function solicitarEgreso(id, nombre) {
        document.getElementById('egresoAnalistaId').value = id;
        document.getElementById('egresoNombreAnalista').textContent = nombre;
        document.getElementById('modalEgreso').classList.remove('hidden');
    }

    function cerrarModalEgreso() {
        document.getElementById('modalEgreso').classList.add('hidden');
    }

    async function ejecutarEgreso(e) {
        e.preventDefault();
        const id = document.getElementById('egresoAnalistaId').value;
        const fecha = document.getElementById('egresoFecha').value;
        const motivo = document.getElementById('egresoMotivo').value;

        const formData = new FormData();
        formData.append('id', id);
        formData.append('fecha_egreso', fecha);
        formData.append('motivo_egreso', motivo);

        try {
            const resp = await fetch('api/analistas.php?action=marcar_egreso', {
                method: 'POST',
                body: formData
            });
            const res = await resp.json();

            if (res.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: 'Egreso Confirmado',
                    text: res.message,
                    confirmButtonColor: '#4f46e5'
                });
                cerrarModalEgreso();
                cargarAnalistas();
            } else {
                showErrorToast(res.message);
            }
        } catch (err) {
            showErrorToast('Error al registrar egreso.');
        }
    }

    // ==========================================
    // FUNCIONES DE CARGA MASIVA DE ANALISTAS
    // ==========================================
    let filasPreviewCarga = [];

    function abrirModalCargaMasiva() {
        filasPreviewCarga = [];
        document.getElementById('textoCargaMasiva').value = '';
        document.getElementById('archivoCsvInput').value = '';
        document.getElementById('contenedorPreview').classList.add('hidden');
        document.getElementById('previewConteo').textContent = '';
        document.getElementById('resultadoCargaBox').classList.add('hidden');
        document.getElementById('btnConfirmarCarga').disabled = true;
        cambiarTabCarga('pegar');
        document.getElementById('modalCargaMasiva').classList.remove('hidden');
    }

    function cerrarModalCargaMasiva() {
        document.getElementById('modalCargaMasiva').classList.add('hidden');
    }

    function cambiarTabCarga(tab) {
        const btnPegar = document.getElementById('tabPegarBtn');
        const btnArchivo = document.getElementById('tabArchivoBtn');
        const panelPegar = document.getElementById('panelPegar');
        const panelArchivo = document.getElementById('panelArchivo');

        if (tab === 'pegar') {
            btnPegar.className = 'pb-2 text-xs font-bold border-b-2 border-emerald-600 text-emerald-700';
            btnArchivo.className = 'pb-2 text-xs font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-700';
            panelPegar.classList.remove('hidden');
            panelArchivo.classList.add('hidden');
        } else {
            btnArchivo.className = 'pb-2 text-xs font-bold border-b-2 border-emerald-600 text-emerald-700';
            btnPegar.className = 'pb-2 text-xs font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-700';
            panelArchivo.classList.remove('hidden');
            panelPegar.classList.add('hidden');
        }
    }

    async function previsualizarCargaMasiva() {
        let texto = document.getElementById('textoCargaMasiva').value.trim();
        const archivoInput = document.getElementById('archivoCsvInput');

        if (!texto && archivoInput.files.length > 0) {
            const file = archivoInput.files[0];
            texto = await file.text();
        }

        if (!texto) {
            showErrorToast('Por favor ingrese o suba los datos para previsualizar.');
            return;
        }

        // Limpiar BOM
        texto = texto.replace(/^\uFEFF/, '');
        const lineas = texto.split(/\r?\n/).map(l => l.trim()).filter(l => l.length > 0);

        if (lineas.length < 2) {
            showErrorToast('Se requieren al menos 2 líneas (encabezado y datos).');
            return;
        }

        // Detectar delimitador
        const primera = lineas[0];
        let sep = ',';
        if (primera.includes('\t')) sep = '\t';
        else if (primera.includes(';')) sep = ';';

        // Parsear filas
        filasPreviewCarga = [];
        const tbody = document.getElementById('tablaPreviewBody');
        tbody.innerHTML = '';

        for (let i = 1; i < lineas.length; i++) {
            const partes = lineas[i].split(sep).map(p => p.trim().replace(/^"|"$/g, ''));
            if (partes.length < 3) continue;

            // Mapear campos esperados
            const supervisor = partes[0] || '';
            const cedula = partes[1] || '';
            const nombres = partes[2] || '';
            const apellidos = partes[3] || '';
            const correo = partes[4] || '';
            const idIntercom = partes[5] || '';
            const rotacion = partes[6] || 'L - V';
            const horario = partes[7] || '8:00am a 5:00pm';
            const ingreso = partes[8] || new Date().toISOString().split('T')[0];
            const transAti = (partes[10] || '').toUpperCase();
            const esAti = transAti === 'SI' || transAti === '1' || transAti === 'S';
            const cartaEnv = (partes[11] || '').toUpperCase();
            const esCarta = cartaEnv === 'SI' || cartaEnv === '1' || cartaEnv === 'S';

            filasPreviewCarga.push({
                supervisor, cedula, nombres, apellidos, correo, idIntercom,
                rotacion, horario, ingreso, esAti, esCarta
            });

            const tr = document.createElement('tr');
            tr.innerHTML = `
                <td class="py-1 px-2 font-mono font-bold">${escapeHtml(cedula)}</td>
                <td class="py-1 px-2 font-semibold text-slate-800">${escapeHtml(nombres + ' ' + apellidos)}</td>
                <td class="py-1 px-2 text-slate-600">${escapeHtml(supervisor)}</td>
                <td class="py-1 px-2 text-slate-600">${escapeHtml(rotacion)}</td>
                <td class="py-1 px-2 text-slate-600">${escapeHtml(horario)}</td>
                <td class="py-1 px-2 text-slate-600">${escapeHtml(ingreso)}</td>
                <td class="py-1 px-2 text-center">${esAti ? '<span class="text-purple-700 font-bold">SÍ</span>' : '<span class="text-slate-400">NO</span>'}</td>
                <td class="py-1 px-2 text-center">${esCarta ? '<span class="text-emerald-700 font-bold">SÍ</span>' : '<span class="text-slate-400">NO</span>'}</td>
            `;
            tbody.appendChild(tr);
        }

        if (filasPreviewCarga.length > 0) {
            document.getElementById('contenedorPreview').classList.remove('hidden');
            document.getElementById('previewConteo').textContent = `${filasPreviewCarga.length} registro(s) listos para importar`;
            document.getElementById('btnConfirmarCarga').disabled = false;
        } else {
            showErrorToast('No se pudieron leer registros válidos.');
            document.getElementById('btnConfirmarCarga').disabled = true;
        }
    }

    async function ejecutarCargaMasiva() {
        const btn = document.getElementById('btnConfirmarCarga');
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin mr-1.5"></i> Importando...';

        const formData = new FormData();
        const archivoInput = document.getElementById('archivoCsvInput');
        const texto = document.getElementById('textoCargaMasiva').value.trim();

        if (archivoInput.files.length > 0) {
            formData.append('archivo', archivoInput.files[0]);
        } else if (texto) {
            formData.append('data_raw', texto);
        } else {
            showErrorToast('No hay datos para enviar.');
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-cloud-arrow-up"></i> Confirmar e Importar Nómina';
            return;
        }

        try {
            const resp = await fetch('api/analistas.php?action=carga_masiva', {
                method: 'POST',
                body: formData
            });
            const res = await resp.json();

            const resBox = document.getElementById('resultadoCargaBox');
            resBox.classList.remove('hidden');

            if (res.status === 'success') {
                resBox.className = 'p-3 rounded-xl text-xs font-semibold bg-emerald-50 border border-emerald-200 text-emerald-800 space-y-1';
                resBox.innerHTML = `
                    <div class="flex items-center text-emerald-900 font-bold mb-1">
                        <i class="fa-solid fa-circle-check text-emerald-600 text-base mr-2"></i>
                        <span>${escapeHtml(res.message)}</span>
                    </div>
                    <div>Creados: <strong>${res.creados}</strong> | Actualizados: <strong>${res.actualizados}</strong></div>
                    ${res.errores && res.errores.length ? `<div class="text-rose-700 text-[11px] mt-1 font-normal">Alertas: ${res.errores.map(e => escapeHtml(e)).join(', ')}</div>` : ''}
                `;

                showSuccessToast('Carga masiva finalizada con éxito.');
                cargarAnalistas();
                setTimeout(() => {
                    cerrarModalCargaMasiva();
                }, 2500);
            } else {
                resBox.className = 'p-3 rounded-xl text-xs font-semibold bg-rose-50 border border-rose-200 text-rose-800';
                resBox.textContent = res.message || 'Error al procesar la carga masiva.';
                showErrorToast(res.message);
            }
        } catch (err) {
            showErrorToast('Error de conexión al importar.');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-cloud-arrow-up"></i> Confirmar e Importar Nómina';
        }
    }

    function escapeHtml(text) {
        if (!text) return '';
        return String(text).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function escapeJs(text) {
        if (!text) return '';
        return String(text).replace(/'/g, "\\'").replace(/"/g, '\\"');
    }

    function formatearFecha(f) {
        if (!f) return '-';
        const partes = f.split('-');
        if (partes.length === 3) {
            return `${partes[2]}/${partes[1]}/${partes[0]}`;
        }
        return f;
    }

    // Inicializar labels de multi-selects
    actualizarMultiSelectAna('ms_ana_supervisor', false);
    actualizarMultiSelectAna('ms_ana_estado', false);
    actualizarMultiSelectAna('ms_ana_horario', false);

    // Inicializar
    cargarAnalistas();

    // Si viene con parámetro ?nuevo=1, abrir modal directamente
    <?php if (isset($_GET['nuevo'])): ?>
        window.addEventListener('DOMContentLoaded', () => {
            abrirModalAnalista();
        });
    <?php endif; ?>
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
