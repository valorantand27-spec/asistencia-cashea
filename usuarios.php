<?php
/**
 * usuarios.php - Gestión de Cuentas de Acceso (Admin & Coordinador)
 */
require_once __DIR__ . '/config.php';
requireAdminOrCoordinador(false);
require_once __DIR__ . '/includes/header.php';

$pdo = getDBConnection();
$supervisores = $pdo->query("SELECT id, nombre FROM supervisores WHERE activo = 1 ORDER BY nombre ASC")->fetchAll();
?>

<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4">
    <div>
        <div class="inline-block bg-slate-900 text-amber-400 px-3 py-1 font-black text-xs uppercase rounded-md tracking-wider mb-1">
            Control de Acceso y Auditoría
        </div>
        <h1 class="text-2xl font-black text-slate-900 tracking-tight">Usuarios del Sistema</h1>
        <p class="text-sm text-slate-500">Administra accesos individuales (<span class="font-mono">nombre.apellido</span>), roles y restablecimiento de contraseñas para trazabilidad exacta.</p>
    </div>

    <button onclick="abrirModalCrearUsuario()" class="inline-flex items-center px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-xl shadow-md transition">
        <i class="fa-solid fa-user-plus mr-2"></i> Nuevo Usuario
    </button>
</div>

<div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden mb-8">
    <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="bg-slate-900 text-white uppercase text-[11px] tracking-wider font-bold">
                    <th class="py-3 px-4">Usuario</th>
                    <th class="py-3 px-4">Nombre Completo</th>
                    <th class="py-3 px-4 text-center">Rol</th>
                    <th class="py-3 px-4">Supervisor Vinculado</th>
                    <th class="py-3 px-4 text-center">Estado</th>
                    <th class="py-3 px-4 text-center">Acciones</th>
                </tr>
            </thead>
            <tbody id="tablaUsuariosBody" class="divide-y divide-slate-200">
                <tr><td colspan="6" class="py-8 text-center text-slate-400">Cargando usuarios...</td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Crear Usuario -->
<div id="modalNuevoUsuario" class="fixed inset-0 bg-slate-950/70 backdrop-blur-sm z-[100] hidden flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 border border-slate-200">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
            <h3 class="text-base font-black text-slate-900">Crear Nuevo Usuario</h3>
            <button onclick="cerrarModalCrearUsuario()" class="text-slate-400 hover:text-slate-600">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <form id="formNuevoUsuario" onsubmit="crearUsuario(event)" class="space-y-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Nombre Completo *</label>
                <input type="text" id="usrNombre" name="nombre" required oninput="sugerirUsername()" placeholder="Ej: Maria Perez" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Usuario de Acceso *</label>
                <input type="text" id="usrUsername" name="username" required placeholder="Ej: maria.perez" class="w-full px-3 py-2 text-xs font-mono border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none lowercase">
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Rol *</label>
                    <select id="usrRol" name="rol" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        <option value="supervisor">Supervisor</option>
                        <option value="coordinador">Coordinador</option>
                        <?php if (esAdmin($currentRole)): ?>
                            <option value="admin">Admin (Total)</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Contraseña Inicial *</label>
                    <input type="text" id="usrPassword" name="password" value="1234" required minlength="4" class="w-full px-3 py-2 text-xs font-mono border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                </div>
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1">Vincular a Supervisor (Opcional)</label>
                <select id="usrSupId" name="supervisor_id" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                    <option value="">Ninguno / No aplica</option>
                    <?php foreach ($supervisores as $s): ?>
                        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end space-x-2">
                <button type="button" onclick="cerrarModalCrearUsuario()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-lg">Cancelar</button>
                <button type="submit" class="px-5 py-2 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold rounded-lg">Crear Usuario</button>
            </div>
        </form>
    </div>
</div>

<script>
    const ES_ADMIN = <?= esAdmin($currentRole) ? 'true' : 'false' ?>;
    const MI_USER_ID = <?= intval($_SESSION['user_id'] ?? 0) ?>;

    async function cargarUsuarios() {
        try {
            const resp = await fetch('api/auth.php?action=list_users');
            const res = await resp.json();
            const tbody = document.getElementById('tablaUsuariosBody');

            if (res.status !== 'success') {
                tbody.innerHTML = `<tr><td colspan="6" class="py-8 text-center text-rose-500">${res.message}</td></tr>`;
                return;
            }

            tbody.innerHTML = '';
            res.data.forEach(u => {
                let badgeRol = '';
                if (u.rol === 'admin') {
                    badgeRol = '<span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-purple-100 text-purple-900 border border-purple-300 uppercase">Admin</span>';
                } else if (u.rol === 'coordinador') {
                    badgeRol = '<span class="px-2.5 py-0.5 rounded-full text-[10px] font-black bg-amber-100 text-amber-900 border border-amber-300 uppercase">Coordinador</span>';
                } else {
                    badgeRol = '<span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-100 text-slate-700 border border-slate-300 uppercase">Supervisor</span>';
                }

                const badgeEstado = (parseInt(u.activo) === 1)
                    ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Activo</span>'
                    : '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800">Inactivo</span>';

                const puedeGestionar = ES_ADMIN || u.rol !== 'admin';

                const tr = document.createElement('tr');
                tr.className = 'hover:bg-slate-50 ' + (parseInt(u.activo) === 0 ? 'opacity-60 bg-rose-50/30' : '');
                tr.innerHTML = `
                    <td class="py-2.5 px-4 font-mono font-bold text-slate-900">@${escapeHtml(u.username)}</td>
                    <td class="py-2.5 px-4 font-semibold text-slate-800">${escapeHtml(u.nombre)}</td>
                    <td class="py-2.5 px-4 text-center">${badgeRol}</td>
                    <td class="py-2.5 px-4 text-slate-600">${escapeHtml(u.supervisor_nombre || '-')}</td>
                    <td class="py-2.5 px-4 text-center">${badgeEstado}</td>
                    <td class="py-2.5 px-4 text-center whitespace-nowrap space-x-1">
                        ${puedeGestionar ? `
                            <button onclick="restablecerClave(${u.id}, '${escapeJs(u.username)}')" class="px-2.5 py-1 bg-amber-100 hover:bg-amber-200 text-amber-900 font-bold rounded-lg text-[11px] transition" title="Restablecer / Asignar nueva contraseña">
                                <i class="fa-solid fa-key mr-1"></i> Clave
                            </button>
                            ${(u.id != MI_USER_ID && u.username !== 'admin') ? `
                                <button onclick="toggleActivo(${u.id}, '${escapeJs(u.username)}', ${u.activo})" class="px-2.5 py-1 ${u.activo == 1 ? 'bg-rose-100 hover:bg-rose-200 text-rose-800' : 'bg-emerald-100 hover:bg-emerald-200 text-emerald-800'} font-bold rounded-lg text-[11px] transition">
                                    ${u.activo == 1 ? 'Desactivar' : 'Activar'}
                                </button>
                            ` : ''}
                        ` : '<span class="text-slate-400 text-[10px]">Protegido</span>'}
                    </td>
                `;
                tbody.appendChild(tr);
            });
        } catch (e) {
            console.error(e);
        }
    }

    function sugerirUsername() {
        const nom = document.getElementById('usrNombre').value.trim().toLowerCase()
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9\s]/g, ' ');
        const partes = nom.split(/\s+/).filter(Boolean);
        document.getElementById('usrUsername').value = partes.length >= 2 ? `${partes[0]}.${partes[1]}` : (partes[0] || '');
    }

    function abrirModalCrearUsuario() {
        document.getElementById('formNuevoUsuario').reset();
        document.getElementById('usrPassword').value = '1234';
        document.getElementById('modalNuevoUsuario').classList.remove('hidden');
    }

    function cerrarModalCrearUsuario() {
        document.getElementById('modalNuevoUsuario').classList.add('hidden');
    }

    async function crearUsuario(e) {
        e.preventDefault();
        const formData = new FormData(document.getElementById('formNuevoUsuario'));
        try {
            const resp = await fetch('api/auth.php?action=create_user', { method: 'POST', body: formData });
            const res = await resp.json();
            if (res.status === 'success') {
                showSuccessToast(res.message);
                cerrarModalCrearUsuario();
                cargarUsuarios();
            } else {
                showErrorToast(res.message);
            }
        } catch (err) {
            showErrorToast('Error de conexión.');
        }
    }

    async function restablecerClave(id, username) {
        const { value: nuevaClave } = await Swal.fire({
            title: `Restablecer clave de @${username}`,
            input: 'text',
            inputLabel: 'Ingrese la nueva contraseña (mín. 4 caracteres)',
            inputValue: '1234',
            showCancelButton: true,
            confirmButtonColor: '#f59e0b',
            confirmButtonText: 'Guardar Clave',
            cancelButtonText: 'Cancelar',
            inputValidator: (v) => (!v || v.length < 4) ? 'Debe tener al menos 4 caracteres' : null
        });

        if (nuevaClave) {
            const formData = new FormData();
            formData.append('id', id);
            formData.append('password', nuevaClave);

            const resp = await fetch('api/auth.php?action=reset_password', { method: 'POST', body: formData });
            const res = await resp.json();
            if (res.status === 'success') {
                showSuccessToast(res.message);
            } else {
                showErrorToast(res.message);
            }
        }
    }

    async function toggleActivo(id, username, activoActual) {
        const fd = new FormData();
        fd.append('id', id);
        const resp = await fetch('api/auth.php?action=toggle_active', { method: 'POST', body: fd });
        const res = await resp.json();
        if (res.status === 'success') {
            showSuccessToast(res.message);
            cargarUsuarios();
        } else {
            showErrorToast(res.message);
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

    cargarUsuarios();
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
