<?php
/**
 * includes/header.php - Encabezado, navegación protegida por sesión y cambio de contraseña
 */
require_once __DIR__ . '/../config.php';
requireAuth(false);

$currentUserId = intval($_SESSION['user_id'] ?? 0);
$currentUsername = $_SESSION['usuario_username'] ?? '';
$currentUserName = $_SESSION['usuario_nombre'] ?? 'Usuario';
$currentRole = $_SESSION['current_role'] ?? 'supervisor';
$esCoordOAdmin = esAdminOCoordinador($currentRole);
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!DOCTYPE html>
<html lang="es" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Asistencia | Cashea Pagos</title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        brand: {
                            50: '#eef2ff',
                            100: '#e0e7ff',
                            500: '#6366f1',
                            600: '#4f46e5',
                            700: '#4338ca',
                            900: '#312e81',
                        },
                        cashea: {
                            yellow: '#facc15',
                            dark: '#0f172a',
                            teal: '#0d9488',
                            coral: '#fb7185'
                        }
                    }
                }
            }
        }
    </script>
    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        /* Estilos de asistencias basados en la imagen 4 */
        .badge-ap { background-color: #34d399 !important; color: #064e3b !important; font-weight: 700; } /* Asistencia Puntual */
        .badge-dl { background-color: #4b5563 !important; color: #f3f4f6 !important; font-weight: 700; } /* Dia Libre */
        .badge-t  { background-color: #fed7aa !important; color: #9a3412 !important; font-weight: 700; } /* Tarde */
        .badge-j  { background-color: #fef08a !important; color: #854d0e !important; font-weight: 700; } /* Justificado */
        .badge-e  { background-color: #38bdf8 !important; color: #0c4a6e !important; font-weight: 700; } /* Falta Injustificada */
        .badge-cal{ background-color: #ffffff !important; color: #1f2937 !important; border: 1px solid #d1d5db !important; font-weight: 700; } /* Capacitacion */
        .badge-r  { background-color: #fca5a5 !important; color: #991b1b !important; font-weight: 700; } /* Retiro / Egreso */
        
        .pulse-alert {
            animation: pulse-border 1.5s infinite;
        }
        @keyframes pulse-border {
            0% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
            70% { box-shadow: 0 0 0 6px rgba(239, 68, 68, 0); }
            100% { box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
        }

        /* Scrollbar estilizado */
        .custom-scroll::-webkit-scrollbar {
            height: 12px;
            width: 8px;
        }
        .custom-scroll::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        .custom-scroll::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 6px;
        }
        .custom-scroll::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }

        /* Colores totalmente opacos para columnas fijas al hacer scroll horizontal */
        .sticky-col-header {
            background-color: #0f172a !important; /* slate-900 sólido */
            position: sticky;
            z-index: 30;
        }
        .sticky-col-row-even {
            background-color: #ffffff !important; /* blanco sólido */
            position: sticky;
            z-index: 20;
        }
        .sticky-col-row-odd {
            background-color: #f8fafc !important; /* slate-50 sólido */
            position: sticky;
            z-index: 20;
        }

        /* Input editable dentro de celda */
        .cell-input {
            width: 100%;
            height: 100%;
            text-align: center;
            font-weight: 800;
            font-size: 11px;
            background: transparent;
            border: none;
            outline: none;
            text-transform: uppercase;
            cursor: pointer;
        }
        .cell-input:focus {
            background-color: #ffffff;
            color: #0f172a;
            box-shadow: inset 0 0 0 2px #4f46e5;
            cursor: text;
        }
    </style>
</head>
<body class="h-full flex flex-col font-sans text-slate-800 antialiased">

    <!-- Barra de Navegación Superior con Espaciado Generoso y Elegante -->
    <header class="bg-slate-900 text-white shadow-lg sticky top-0 z-50 border-b border-slate-800">
        <div class="max-w-[98%] mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-20">
                
                <!-- Logo & Identidad de Marca -->
                <div class="flex items-center space-x-4 pr-6 border-r border-slate-800">
                    <a href="index.php" class="flex items-center space-x-3.5 group">
                        <div class="w-11 h-11 rounded-xl bg-amber-400 flex items-center justify-center text-slate-950 font-black shadow-md text-2xl group-hover:bg-amber-300 transition">
                            C
                        </div>
                        <div>
                            <div class="flex items-center space-x-2">
                                <span class="font-black text-xl tracking-tight text-white group-hover:text-amber-400 transition">Cashea Pagos</span>
                                <span class="text-[10px] px-2 py-0.5 rounded bg-amber-400 text-slate-950 font-black uppercase tracking-wider">Asistencia</span>
                            </div>
                        </div>
                    </a>
                </div>

                <!-- Enlaces del Menú con amplio espacio entre ellos -->
                <nav class="hidden xl:flex items-center space-x-3 2xl:space-x-5 flex-1 justify-center px-6">
                    <a href="index.php" class="px-4 py-2.5 rounded-xl text-sm font-semibold transition flex items-center space-x-2.5 <?= ($currentPage === 'index') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        <i class="fa-solid fa-chart-pie text-sm"></i>
                        <span>Tablero Resumen</span>
                    </a>
                    
                    <a href="asistencia.php" class="px-4 py-2.5 rounded-xl text-sm font-semibold transition flex items-center space-x-2.5 <?= ($currentPage === 'asistencia') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        <i class="fa-solid fa-calendar-check text-sm"></i>
                        <span>Matriz Asistencia</span>
                    </a>

                    <a href="analistas.php" class="px-4 py-2.5 rounded-xl text-sm font-semibold transition flex items-center space-x-2.5 <?= ($currentPage === 'analistas') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        <i class="fa-solid fa-users text-sm"></i>
                        <span>Analistas</span>
                    </a>

                    <?php if ($esCoordOAdmin): ?>
                    <a href="supervisores.php" class="px-4 py-2.5 rounded-xl text-sm font-semibold transition flex items-center space-x-2.5 <?= ($currentPage === 'supervisores') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        <i class="fa-solid fa-user-tie text-sm"></i>
                        <span>Supervisores</span>
                    </a>
                    <a href="usuarios.php" class="px-4 py-2.5 rounded-xl text-sm font-semibold transition flex items-center space-x-2.5 <?= ($currentPage === 'usuarios') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        <i class="fa-solid fa-user-lock text-sm"></i>
                        <span>Usuarios</span>
                    </a>
                    <?php endif; ?>

                    <a href="adh.php" class="px-4 py-2.5 rounded-xl text-sm font-semibold transition flex items-center space-x-2.5 <?= ($currentPage === 'adh') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        <i class="fa-solid fa-calculator text-sm"></i>
                        <span>Calculadora ADH & WhatsApp</span>
                    </a>
                </nav>

                <!-- Bloque de Usuario Autenticado, Cambio de Clave y Salida -->
                <div class="flex items-center space-x-3 pl-6 border-l border-slate-800">
                    <div class="flex items-center space-x-3 bg-slate-800/90 py-1.5 px-3 rounded-xl border border-slate-700 shadow-sm">
                        <div class="w-8 h-8 rounded-lg <?= $esCoordOAdmin ? 'bg-amber-400 text-slate-950' : 'bg-slate-700 text-slate-200' ?> flex items-center justify-center text-sm font-bold shrink-0">
                            <i class="fa-solid <?= ($currentRole === 'admin') ? 'fa-shield-halved' : (($currentRole === 'coordinador') ? 'fa-crown' : 'fa-user-check') ?>"></i>
                        </div>
                        <div class="text-left text-xs pr-2 border-r border-slate-700">
                            <span class="font-extrabold text-white block leading-tight truncate max-w-[140px]"><?= htmlspecialchars($currentUserName) ?></span>
                            <div class="flex items-center space-x-1.5 mt-0.5">
                                <span class="text-[10px] font-mono text-slate-400">@<?= htmlspecialchars($currentUsername) ?></span>
                                <span class="px-1.5 py-0.2 rounded text-[9px] font-black uppercase <?= ($currentRole === 'admin') ? 'bg-purple-500 text-white' : (($currentRole === 'coordinador') ? 'bg-amber-400 text-slate-950' : 'bg-slate-600 text-white') ?>">
                                    <?= htmlspecialchars($currentRole) ?>
                                </span>
                            </div>
                        </div>
                        <div class="flex items-center space-x-1.5">
                            <button type="button" onclick="abrirModalCambiarClave()" class="px-2.5 py-1.5 bg-slate-900 hover:bg-slate-700 text-amber-300 text-[11px] font-bold rounded-lg border border-slate-700 transition flex items-center space-x-1" title="Cambiar mi contraseña">
                                <i class="fa-solid fa-key text-[10px]"></i>
                                <span class="hidden sm:inline">Clave</span>
                            </button>
                            <button type="button" onclick="cerrarSesionUsuario()" class="px-2.5 py-1.5 bg-rose-600/90 hover:bg-rose-600 text-white text-[11px] font-bold rounded-lg transition flex items-center space-x-1" title="Cerrar sesión">
                                <i class="fa-solid fa-right-from-bracket text-[10px]"></i>
                                <span class="hidden sm:inline">Salir</span>
                            </button>
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Menú Móvil / Pantallas Medianas -->
        <div class="xl:hidden border-t border-slate-800 px-4 py-2.5 flex space-x-2 overflow-x-auto text-xs bg-slate-950">
            <a href="index.php" class="px-3 py-1.5 rounded-lg whitespace-nowrap <?= ($currentPage === 'index') ? 'bg-amber-400 text-slate-950 font-bold' : 'text-slate-300' ?>">Tablero</a>
            <a href="asistencia.php" class="px-3 py-1.5 rounded-lg whitespace-nowrap <?= ($currentPage === 'asistencia') ? 'bg-amber-400 text-slate-950 font-bold' : 'text-slate-300' ?>">Asistencia</a>
            <a href="analistas.php" class="px-3 py-1.5 rounded-lg whitespace-nowrap <?= ($currentPage === 'analistas') ? 'bg-amber-400 text-slate-950 font-bold' : 'text-slate-300' ?>">Analistas</a>
            <?php if ($esCoordOAdmin): ?>
            <a href="supervisores.php" class="px-3 py-1.5 rounded-lg whitespace-nowrap <?= ($currentPage === 'supervisores') ? 'bg-amber-400 text-slate-950 font-bold' : 'text-slate-300' ?>">Supervisores</a>
            <a href="usuarios.php" class="px-3 py-1.5 rounded-lg whitespace-nowrap <?= ($currentPage === 'usuarios') ? 'bg-amber-400 text-slate-950 font-bold' : 'text-slate-300' ?>">Usuarios</a>
            <?php endif; ?>
            <a href="adh.php" class="px-3 py-1.5 rounded-lg whitespace-nowrap <?= ($currentPage === 'adh') ? 'bg-amber-400 text-slate-950 font-bold' : 'text-slate-300' ?>">Calculadora & WhatsApp</a>
        </div>
    </header>

    <!-- Modal para Cambiar Propia Contraseña (Disponible para todos los usuarios) -->
    <div id="modalCambiarClave" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm z-[120] hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-sm w-full p-6 border border-slate-200">
            <div class="flex items-center justify-between pb-3 border-b border-slate-100 mb-4">
                <div class="flex items-center space-x-2.5">
                    <div class="w-9 h-9 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center text-base">
                        <i class="fa-solid fa-key"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-black text-slate-900">Cambiar Contraseña</h3>
                        <p class="text-[11px] text-slate-500">Usuario: <span class="font-mono font-bold">@<?= htmlspecialchars($currentUsername) ?></span></p>
                    </div>
                </div>
                <button onclick="cerrarModalCambiarClave()" class="text-slate-400 hover:text-slate-600">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <form id="formCambiarClave" onsubmit="guardarCambioClave(event)" class="space-y-3.5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Contraseña Actual *</label>
                    <input type="password" id="passActual" name="password_actual" required class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Nueva Contraseña (mín. 4 caracteres) *</label>
                    <input type="password" id="passNueva" name="password_nueva" required minlength="4" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Confirmar Nueva Contraseña *</label>
                    <input type="password" id="passConfirmar" name="password_confirmar" required minlength="4" class="w-full px-3 py-2 text-xs border border-slate-300 rounded-lg focus:ring-2 focus:ring-amber-500 focus:outline-none">
                </div>

                <div class="flex items-center justify-end space-x-2 pt-3 border-t border-slate-100">
                    <button type="button" onclick="cerrarModalCambiarClave()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-lg">Cancelar</button>
                    <button type="submit" class="px-4 py-2 bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-black rounded-lg shadow-sm">Actualizar Clave</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const ROL_ACTUAL = '<?= htmlspecialchars($currentRole) ?>';

        function abrirModalCambiarClave() {
            document.getElementById('formCambiarClave').reset();
            document.getElementById('modalCambiarClave').classList.remove('hidden');
            setTimeout(() => document.getElementById('passActual').focus(), 100);
        }

        function cerrarModalCambiarClave() {
            document.getElementById('modalCambiarClave').classList.add('hidden');
        }

        async function guardarCambioClave(e) {
            e.preventDefault();
            const formData = new FormData(document.getElementById('formCambiarClave'));
            try {
                const resp = await fetch('api/auth.php?action=change_password', {
                    method: 'POST',
                    body: formData
                });
                const res = await resp.json();
                if (res.status === 'success') {
                    cerrarModalCambiarClave();
                    Swal.fire({
                        icon: 'success',
                        title: 'Contraseña Actualizada',
                        text: res.message,
                        confirmButtonColor: '#f59e0b'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'No se pudo actualizar',
                        text: res.message,
                        confirmButtonColor: '#0f172a'
                    });
                }
            } catch (err) {
                console.error(err);
            }
        }

        async function cerrarSesionUsuario() {
            try {
                await fetch('api/auth.php?action=logout&json=1', { method: 'POST' });
            } catch (e) {}
            window.location.href = 'login.php';
        }
    </script>

    <!-- Contenido Principal con ancho completo adaptativo -->
    <main class="flex-1 max-w-[98%] w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
