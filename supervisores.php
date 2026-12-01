<?php
/**
 * supervisores.php - Gestión de Supervisores (Rol Coordinador)
 * Con opción de dar de baja / eliminar y reasignar plantilla activa obligatoriamente
 */
require_once __DIR__ . '/config.php';
requireAdminOrCoordinador(false);
require_once __DIR__ . '/includes/header.php';

$pdo = getDBConnection();
?>

<!-- Encabezado -->
<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <div class="inline-block bg-slate-800 text-amber-400 px-3 py-1 font-black text-xs uppercase rounded-md tracking-wider mb-1">
            Gestión Exclusiva del Coordinador
        </div>
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Supervisores de Operaciones</h1>
        <p class="text-sm text-slate-500">Registro, administración, control de equipos asignados y eliminación con reasignación obligatoria de plantilla.</p>
    </div>

    <button onclick="abrirModalSupervisor()" class="inline-flex items-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-md transition">
        <i class="fa-solid fa-user-plus mr-2 text-xs"></i> Registrar Nuevo Supervisor
    </button>
</div>

<!-- Listado de Supervisores con conteo de analistas -->
<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8" id="gridSupervisores">
    <!-- Carga dinámica -->
</div>

<!-- Modal Registrar / Editar Supervisor -->
<div id="modalSupervisor" class="fixed inset-0 bg-slate-950/70 backdrop-blur-sm z-[100] hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 border border-slate-200">
        <div class="flex items-center justify-between mb-4 border-b border-slate-100 pb-3">
            <h3 id="modalSupervisorTitulo" class="text-base font-bold text-slate-900">Registrar Supervisor</h3>
            <button onclick="cerrarModalSupervisor()" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="formSupervisor" onsubmit="guardarSupervisor(event)" class="space-y-4">
            <input type="hidden" id="supervisorId" name="id" value="">

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nombre Completo *</label>
                <input type="text" id="campoNombreSup" name="nombre" required placeholder="Ej: Yamileth Garrido" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Correo Electrónico</label>
                <input type="email" id="campoCorreoSup" name="correo" placeholder="ejemplo@cashea.app" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Teléfono / WhatsApp</label>
                <input type="text" id="campoTelefonoSup" name="telefono" placeholder="Ej: +58 412 1234567" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none">
            </div>

            <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-2">
                <button type="button" onclick="cerrarModalSupervisor()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg">Cancelar</button>
                <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg shadow-sm">Guardar</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Eliminar / Reasignar Supervisor -->
<div id="modalEliminarSupervisor" class="fixed inset-0 bg-slate-950/70 backdrop-blur-sm z-[110] hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 border border-slate-200">
        <div class="flex items-center space-x-3 text-rose-600 mb-4">
            <div class="w-12 h-12 rounded-2xl bg-rose-100 flex items-center justify-center text-xl shrink-0">
                <i class="fa-solid fa-user-xmark"></i>
            </div>
            <div>
                <h3 class="text-base font-black text-slate-900" id="tituloEliminarSup">Eliminar Supervisor</h3>
                <p class="text-xs text-slate-500" id="subtituloEliminarSup">Reasignación de plantilla requerida</p>
            </div>
        </div>

        <input type="hidden" id="eliminarSupervisorId" value="">
        <input type="hidden" id="eliminarSupervisorCant" value="0">

        <div id="cuerpoEliminarSup" class="space-y-4">
            <!-- Se llena dinámicamente con JavaScript -->
        </div>

        <div class="pt-4 border-t border-slate-100 flex items-center justify-end space-x-2 mt-4">
            <button type="button" onclick="cerrarModalEliminarSupervisor()" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                Cancelar
            </button>
            <button type="button" id="btnConfirmarEliminar" onclick="ejecutarEliminarSupervisor()" class="px-5 py-2.5 bg-rose-600 hover:bg-rose-700 text-white text-xs font-black rounded-xl shadow-md transition">
                Confirmar Baja
            </button>
        </div>
    </div>
</div>

<script>
    let supervisoresCache = [];

    async function cargarSupervisores() {
        try {
            const resp = await fetch('api/supervisores.php?action=list');
            const data = await resp.json();
            if (data.status === 'success') {
                supervisoresCache = data.data;
                renderizarGridSupervisores(supervisoresCache);
            }
        } catch (e) {
            console.error('Error al cargar supervisores:', e);
        }
    }

    function renderizarGridSupervisores(lista) {
        const grid = document.getElementById('gridSupervisores');
        grid.innerHTML = '';

        if (lista.length === 0) {
            grid.innerHTML = `<div class="col-span-full text-center py-12 text-slate-400">No hay supervisores registrados.</div>`;
            return;
        }

        lista.forEach(s => {
            const card = document.createElement('div');
            card.className = 'bg-white rounded-2xl border border-slate-200 shadow-sm p-5 hover:border-indigo-300 transition flex flex-col justify-between';
            card.innerHTML = `
                <div>
                    <div class="flex items-start justify-between mb-3">
                        <div class="flex items-center space-x-3">
                            <div class="w-11 h-11 rounded-xl bg-slate-900 text-amber-400 flex items-center justify-center font-bold text-lg shadow-sm">
                                <i class="fa-solid fa-user-tie"></i>
                            </div>
                            <div>
                                <h4 class="font-extrabold text-slate-900 text-sm leading-tight">${escapeHtml(s.nombre)}</h4>
                                <span class="text-[11px] text-slate-400 block">${escapeHtml(s.correo || 'Sin correo')}</span>
                            </div>
                        </div>

                        <!-- Botones de Acción: Editar y Eliminar -->
                        <div class="flex items-center space-x-1">
                            <button onclick="editarSupervisor(${s.id})" class="text-slate-400 hover:text-indigo-600 p-1.5 rounded-lg hover:bg-indigo-50 transition" title="Editar datos">
                                <i class="fa-solid fa-pen-to-square text-xs"></i>
                            </button>
                            <button onclick="iniciarEliminarSupervisor(${s.id}, '${escapeJs(s.nombre)}', ${s.cant_ejecutivo})" class="text-slate-400 hover:text-rose-600 p-1.5 rounded-lg hover:bg-rose-50 transition" title="Eliminar supervisor">
                                <i class="fa-solid fa-trash-can text-xs"></i>
                            </button>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2 py-3 border-y border-slate-100 text-center my-3 bg-slate-50 rounded-xl">
                        <div>
                            <span class="block text-lg font-black text-slate-900">${s.cant_ejecutivo}</span>
                            <span class="text-[10px] uppercase font-bold text-slate-500">Activos</span>
                        </div>
                        <div>
                            <span class="block text-lg font-black text-amber-600">${s.cant_nuevo_ingreso}</span>
                            <span class="text-[10px] uppercase font-bold text-slate-500">Nuevos</span>
                        </div>
                        <div>
                            <span class="block text-lg font-black text-rose-600">${s.cant_egreso}</span>
                            <span class="text-[10px] uppercase font-bold text-slate-500">Egresos</span>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs pt-2 border-t border-slate-100">
                    <a href="asistencia.php?supervisor_id=${s.id}" class="text-amber-600 hover:text-amber-700 font-bold flex items-center space-x-1">
                        <i class="fa-solid fa-calendar-check text-[10px]"></i>
                        <span>Ver Asistencia &rarr;</span>
                    </a>
                    <a href="analistas.php?supervisor_id=${s.id}" class="text-indigo-600 hover:text-indigo-700 font-semibold flex items-center space-x-1">
                        <i class="fa-solid fa-users text-[10px]"></i>
                        <span>Ver Analistas</span>
                    </a>
                </div>
            `;
            grid.appendChild(card);
        });
    }

    function abrirModalSupervisor() {
        document.getElementById('formSupervisor').reset();
        document.getElementById('supervisorId').value = '';
        document.getElementById('modalSupervisorTitulo').textContent = 'Registrar Nuevo Supervisor';
        document.getElementById('modalSupervisor').classList.remove('hidden');
    }

    function cerrarModalSupervisor() {
        document.getElementById('modalSupervisor').classList.add('hidden');
    }

    function editarSupervisor(id) {
        const s = supervisoresCache.find(x => x.id == id);
        if (!s) return;

        document.getElementById('supervisorId').value = s.id;
        document.getElementById('modalSupervisorTitulo').textContent = `Editar Supervisor: ${s.nombre}`;
        document.getElementById('campoNombreSup').value = s.nombre;
        document.getElementById('campoCorreoSup').value = s.correo || '';
        document.getElementById('campoTelefonoSup').value = s.telefono || '';

        document.getElementById('modalSupervisor').classList.remove('hidden');
    }

    async function guardarSupervisor(e) {
        e.preventDefault();
        const id = document.getElementById('supervisorId').value;
        const formData = new FormData(document.getElementById('formSupervisor'));
        const action = id ? 'update' : 'create';

        try {
            const resp = await fetch(`api/supervisores.php?action=${action}`, {
                method: 'POST',
                body: formData
            });
            const res = await resp.json();

            if (res.status === 'success') {
                showSuccessToast(res.message);
                cerrarModalSupervisor();
                cargarSupervisores();
            } else {
                showErrorToast(res.message);
            }
        } catch (err) {
            showErrorToast('Error al guardar supervisor.');
        }
    }

    /**
     * Eliminación de Supervisor con Reasignación Obligatoria si tiene plantilla asignada
     */
    function iniciarEliminarSupervisor(id, nombre, cantEjecutivos) {
        document.getElementById('eliminarSupervisorId').value = id;
        document.getElementById('eliminarSupervisorCant').value = cantEjecutivos;
        document.getElementById('tituloEliminarSup').textContent = `Eliminar a ${nombre}`;

        const cuerpo = document.getElementById('cuerpoEliminarSup');
        cuerpo.innerHTML = '';

        if (cantEjecutivos > 0) {
            // Generar opciones con los DEMÁS supervisores activos
            const otrosSupervisores = supervisoresCache.filter(x => x.id != id);

            let opcionesSelect = '<option value="">-- Seleccionar supervisor destino --</option>';
            otrosSupervisores.forEach(otro => {
                opcionesSelect += `<option value="${otro.id}">${escapeHtml(otro.nombre)} (Actualmente tiene ${otro.cant_ejecutivo} analistas)</option>`;
            });

            cuerpo.innerHTML = `
                <div class="bg-amber-50 border border-amber-200 rounded-xl p-3.5 text-xs text-amber-900 space-y-1.5">
                    <p class="font-bold flex items-center text-amber-800">
                        <i class="fa-solid fa-triangle-exclamation mr-1.5 text-amber-600"></i>
                        Este supervisor tiene ${cantEjecutivos} analistas asignados en su equipo.
                    </p>
                    <p class="text-amber-700 leading-relaxed">
                        Para poder eliminarlo, debes reasignar toda su plantilla activa a otro supervisor responsable.
                    </p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-800 mb-1.5">Reasignar plantilla de analistas a: *</label>
                    <select id="selectReasignacionSup" class="w-full px-3 py-2 text-xs border-2 border-slate-300 rounded-xl focus:border-indigo-500 focus:outline-none font-semibold">
                        ${opcionesSelect}
                    </select>
                </div>
            `;
            document.getElementById('btnConfirmarEliminar').textContent = 'Reasignar Plantilla y Eliminar';
        } else {
            cuerpo.innerHTML = `
                <p class="text-xs text-slate-600 leading-relaxed">
                    ¿Está seguro de que desea eliminar al supervisor <strong>${escapeHtml(nombre)}</strong>?<br>
                    Este supervisor no tiene analistas asignados actualmente.
                </p>
            `;
            document.getElementById('btnConfirmarEliminar').textContent = 'Eliminar Supervisor';
        }

        document.getElementById('modalEliminarSupervisor').classList.remove('hidden');
    }

    function cerrarModalEliminarSupervisor() {
        document.getElementById('modalEliminarSupervisor').classList.add('hidden');
    }

    async function ejecutarEliminarSupervisor() {
        const id = document.getElementById('eliminarSupervisorId').value;
        const cant = parseInt(document.getElementById('eliminarSupervisorCant').value);
        let nuevoSupId = '';

        if (cant > 0) {
            const select = document.getElementById('selectReasignacionSup');
            nuevoSupId = select ? select.value : '';

            if (!nuevoSupId) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Selección Requerida',
                    text: 'Debe seleccionar un supervisor para reasignar la plantilla antes de continuar.',
                    confirmButtonColor: '#e11d48'
                });
                return;
            }
        }

        const formData = new FormData();
        formData.append('id', id);
        if (nuevoSupId) {
            formData.append('nuevo_supervisor_id', nuevoSupId);
        }

        try {
            const resp = await fetch('api/supervisores.php?action=delete', {
                method: 'POST',
                body: formData
            });
            const res = await resp.json();

            if (res.status === 'success') {
                cerrarModalEliminarSupervisor();
                Swal.fire({
                    icon: 'success',
                    title: 'Supervisor Eliminado',
                    text: res.message,
                    confirmButtonColor: '#4f46e5'
                });
                cargarSupervisores();
            } else {
                showErrorToast(res.message);
            }
        } catch (e) {
            showErrorToast('Error al procesar la solicitud.');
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

    cargarSupervisores();

    <?php if (isset($_GET['nuevo'])): ?>
        window.addEventListener('DOMContentLoaded', () => {
            abrirModalSupervisor();
        });
    <?php endif; ?>
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
