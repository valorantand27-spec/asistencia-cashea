<?php
/**
 * includes/header.php - Encabezado, navegación con espaciado amplio y protección de contraseña 1234 para Coordinador
 */
require_once __DIR__ . '/../config.php';

// Manejo de rol simulado en sesión
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'switch_role_auth') {
    $targetRole = trim($_POST['role'] ?? 'supervisor');
    $password = trim($_POST['password'] ?? '');

    if ($targetRole === 'coordinador') {
        $claveValida = defined('COORDINADOR_PASSWORD') ? COORDINADOR_PASSWORD : '1234';
        if ($password === $claveValida) {
            $_SESSION['current_role'] = 'coordinador';
            jsonResponse(['status' => 'success', 'message' => 'Acceso concedido como Coordinador.']);
        } else {
            jsonResponse(['status' => 'error', 'message' => 'Contraseña incorrecta. Acceso restringido a Coordinador.'], 401);
        }
    } else {
        $_SESSION['current_role'] = 'supervisor';
        jsonResponse(['status' => 'success', 'message' => 'Cambiado a rol Supervisor.']);
    }
}

$currentRole = $_SESSION['current_role'] ?? 'supervisor'; // Por defecto supervisor para seguridad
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

                    <?php if ($currentRole === 'coordinador'): ?>
                    <a href="supervisores.php" class="px-4 py-2.5 rounded-xl text-sm font-semibold transition flex items-center space-x-2.5 <?= ($currentPage === 'supervisores') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        <i class="fa-solid fa-user-tie text-sm"></i>
                        <span>Supervisores</span>
                    </a>
                    <?php endif; ?>

                    <a href="adh.php" class="px-4 py-2.5 rounded-xl text-sm font-semibold transition flex items-center space-x-2.5 <?= ($currentPage === 'adh') ? 'bg-amber-400 text-slate-950 font-bold shadow-md' : 'text-slate-300 hover:bg-slate-800 hover:text-white' ?>">
                        <i class="fa-solid fa-calculator text-sm"></i>
                        <span>Calculadora ADH & WhatsApp</span>
                    </a>
                </nav>

                <!-- Bloque de Autenticación de Rol con Contraseña para Coordinador (1234) -->
                <div class="flex items-center space-x-4 pl-6 border-l border-slate-800">
                    <div class="flex items-center space-x-3 bg-slate-800/90 py-2 px-3.5 rounded-xl border border-slate-700 shadow-sm">
                        <div class="w-8 h-8 rounded-lg <?= ($currentRole === 'coordinador') ? 'bg-amber-400 text-slate-950' : 'bg-slate-700 text-slate-300' ?> flex items-center justify-center text-sm font-bold">
                            <i class="fa-solid <?= ($currentRole === 'coordinador') ? 'fa-crown' : 'fa-user-shield' ?>"></i>
                        </div>
                        <div class="text-left text-xs">
                            <span class="text-slate-400 block text-[10px] leading-tight font-medium">Rol Activo:</span>
                            <span class="font-extrabold text-white uppercase tracking-wider text-[11px]"><?= $currentRole ?></span>
                        </div>
                        <div class="pl-2 border-l border-slate-700">
                            <select id="headerRoleSelector" onchange="gestionarCambioRol(this.value)" class="bg-slate-900 text-amber-300 text-xs font-bold rounded-lg px-2.5 py-1.5 outline-none border border-slate-700 cursor-pointer hover:border-amber-400 transition">
                                <option value="supervisor" <?= ($currentRole === 'supervisor') ? 'selected' : '' ?>>Supervisor (Marcado)</option>
                                <option value="coordinador" <?= ($currentRole === 'coordinador') ? 'selected' : '' ?>>Coordinador (Acceso Total 🔒)</option>
                            </select>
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
            <?php if ($currentRole === 'coordinador'): ?>
            <a href="supervisores.php" class="px-3 py-1.5 rounded-lg whitespace-nowrap <?= ($currentPage === 'supervisores') ? 'bg-amber-400 text-slate-950 font-bold' : 'text-slate-300' ?>">Supervisores</a>
            <?php endif; ?>
            <a href="adh.php" class="px-3 py-1.5 rounded-lg whitespace-nowrap <?= ($currentPage === 'adh') ? 'bg-amber-400 text-slate-950 font-bold' : 'text-slate-300' ?>">Calculadora & WhatsApp</a>
        </div>
    </header>

    <!-- Modal de Contraseña para Coordinador (1234) -->
    <div id="modalClaveCoordinador" class="fixed inset-0 bg-slate-950/80 backdrop-blur-sm z-[100] hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-sm w-full p-6 text-center border border-slate-200">
            <div class="w-14 h-14 bg-amber-100 text-amber-600 rounded-2xl flex items-center justify-center text-2xl mx-auto mb-4 shadow-sm">
                <i class="fa-solid fa-lock"></i>
            </div>
            <h3 class="text-lg font-black text-slate-900 mb-1">Acceso de Coordinador</h3>
            <p class="text-xs text-slate-500 mb-4 leading-relaxed">
                Este rol tiene permisos para registrar supervisores, modificar analistas y gestionar la nómina. Ingrese la clave de seguridad.
            </p>

            <form onsubmit="verificarClaveCoordinador(event)" class="space-y-4">
                <div>
                    <input type="password" id="inputClaveCoord" placeholder="Ingrese contraseña..." autofocus class="w-full text-center text-lg tracking-widest font-mono font-bold px-3 py-2.5 border-2 border-slate-300 rounded-xl focus:border-amber-500 focus:ring-2 focus:ring-amber-200 focus:outline-none">
                </div>

                <div class="flex items-center space-x-2 pt-2">
                    <button type="button" onclick="cancelarCambioCoordinador()" class="flex-1 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold rounded-xl transition">
                        Cancelar
                    </button>
                    <button type="submit" class="flex-1 py-2.5 bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-black rounded-xl shadow-md transition">
                        Verificar &rarr;
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const ROL_ACTUAL = '<?= $currentRole ?>';

        function gestionarCambioRol(nuevoRol) {
            if (nuevoRol === 'coordinador') {
                document.getElementById('inputClaveCoord').value = '';
                document.getElementById('modalClaveCoordinador').classList.remove('hidden');
                setTimeout(() => {
                    document.getElementById('inputClaveCoord').focus();
                }, 100);
            } else {
                enviarCambioRol('supervisor', '');
            }
        }

        function cancelarCambioCoordinador() {
            document.getElementById('modalClaveCoordinador').classList.add('hidden');
            document.getElementById('headerRoleSelector').value = ROL_ACTUAL;
        }

        async function verificarClaveCoordinador(e) {
            e.preventDefault();
            const pass = document.getElementById('inputClaveCoord').value.trim();
            if (!pass) return;

            enviarCambioRol('coordinador', pass);
        }

        async function enviarCambioRol(rol, pass) {
            const formData = new FormData();
            formData.append('action', 'switch_role_auth');
            formData.append('role', rol);
            formData.append('password', pass);

            try {
                const resp = await fetch('includes/header.php', {
                    method: 'POST',
                    body: formData
                });
                const res = await resp.json();

                if (res.status === 'success') {
                    window.location.reload();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Acceso Denegado',
                        text: res.message,
                        confirmButtonColor: '#0f172a'
                    });
                    cancelarCambioCoordinador();
                }
            } catch (err) {
                console.error('Error al cambiar de rol:', err);
                cancelarCambioCoordinador();
            }
        }
    </script>

    <!-- Contenido Principal con ancho completo adaptativo -->
    <main class="flex-1 max-w-[98%] w-full mx-auto px-4 sm:px-6 lg:px-8 py-6">
