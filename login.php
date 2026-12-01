<?php
/**
 * login.php - Inicio de sesión individual para trazabilidad y auditoría
 */
require_once __DIR__ . '/config.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$pdo = getDBConnection();
sincronizarUsuariosPorDefecto($pdo);
?>
<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-950">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión | Sistema de Asistencia Cashea Pagos</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="h-full flex items-center justify-center p-4 bg-gradient-to-br from-slate-950 via-slate-900 to-slate-950 font-sans antialiased">

    <div class="max-w-md w-full">
        <!-- Logo y Título -->
        <div class="text-center mb-7">
            <div class="w-16 h-16 rounded-2xl bg-amber-400 text-slate-950 font-black text-3xl flex items-center justify-center mx-auto shadow-lg shadow-amber-400/20 mb-4">
                C
            </div>
            <h1 class="text-2xl font-black text-white tracking-tight">Cashea Pagos</h1>
            <p class="text-xs font-bold text-amber-400 uppercase tracking-widest mt-1">Sistema de Control de Asistencia</p>
        </div>

        <!-- Tarjeta de Login -->
        <div class="bg-white rounded-3xl shadow-2xl p-8 border border-slate-200">
            <div class="mb-6">
                <h2 class="text-lg font-black text-slate-900">Acceso al Sistema</h2>
                <p class="text-xs text-slate-500 mt-1">Inicia sesión con tu usuario personal (<span class="font-mono text-slate-700">nombre.apellido</span>) para registrar y auditar movimientos.</p>
            </div>

            <div id="loginError" class="hidden mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold flex items-center">
                <i class="fa-solid fa-circle-exclamation mr-2 text-sm"></i>
                <span id="loginErrorText"></span>
            </div>

            <form id="formLogin" onsubmit="iniciarSesion(event)" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Usuario *</label>
                    <div class="relative">
                        <i class="fa-solid fa-user absolute left-3.5 top-3 text-slate-400 text-xs"></i>
                        <input type="text" id="loginUsername" name="username" required autofocus autocomplete="username"
                               placeholder="Ej: ivan.rodriguez o nombre.apellido"
                               class="w-full pl-9 pr-3 py-2.5 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none lowercase">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">Contraseña *</label>
                    <div class="relative">
                        <i class="fa-solid fa-lock absolute left-3.5 top-3 text-slate-400 text-xs"></i>
                        <input type="password" id="loginPassword" name="password" required autocomplete="current-password"
                               placeholder="••••••••"
                               class="w-full pl-9 pr-10 py-2.5 text-sm border border-slate-300 rounded-xl focus:ring-2 focus:ring-amber-500 focus:border-amber-500 focus:outline-none">
                        <button type="button" onclick="togglePassLogin()" class="absolute right-3 top-2.5 text-slate-400 hover:text-slate-600 p-1">
                            <i class="fa-solid fa-eye text-xs" id="iconEyeLogin"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" id="btnLogin"
                        class="w-full py-3 bg-amber-400 hover:bg-amber-500 active:bg-amber-600 text-slate-950 font-black text-sm rounded-xl shadow-md transition flex items-center justify-center space-x-2">
                    <span>Ingresar al Sistema</span>
                    <i class="fa-solid fa-arrow-right"></i>
                </button>
            </form>

            <div class="mt-6 pt-4 border-t border-slate-100 text-[11px] text-slate-400 text-center leading-relaxed">
                Cada supervisor y coordinador accede con su usuario asignado.<br>
                Una vez dentro podrás cambiar tu contraseña desde la barra superior.
            </div>
        </div>
    </div>

    <script>
        function togglePassLogin() {
            const input = document.getElementById('loginPassword');
            const icon = document.getElementById('iconEyeLogin');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        async function iniciarSesion(e) {
            e.preventDefault();
            const btn = document.getElementById('btnLogin');
            const errBox = document.getElementById('loginError');
            const errText = document.getElementById('loginErrorText');

            errBox.classList.add('hidden');
            btn.disabled = true;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> <span>Verificando...</span>';

            const formData = new FormData(document.getElementById('formLogin'));
            try {
                const resp = await fetch('api/auth.php?action=login', {
                    method: 'POST',
                    body: formData
                });
                const res = await resp.json();

                if (res.status === 'success') {
                    window.location.href = res.redirect || 'index.php';
                } else {
                    errText.textContent = res.message || 'Credenciales inválidas.';
                    errBox.classList.remove('hidden');
                    btn.disabled = false;
                    btn.innerHTML = '<span>Ingresar al Sistema</span> <i class="fa-solid fa-arrow-right"></i>';
                }
            } catch (err) {
                errText.textContent = 'Error de conexión con el servidor.';
                errBox.classList.remove('hidden');
                btn.disabled = false;
                btn.innerHTML = '<span>Ingresar al Sistema</span> <i class="fa-solid fa-arrow-right"></i>';
            }
        }
    </script>
</body>
</html>
