<?php
/**
 * Configuración del Sistema de Asistencia - Cashea Pagos
 */

// Zona horaria
date_default_timezone_set('America/Caracas');

// Configuración de Sesión
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configuración de Base de Datos
// Por defecto usa SQLite para funcionamiento autónomo e inmediato sin configurar servidores adicionales.
// En Railway, si existe un Volume montado (RAILWAY_VOLUME_MOUNT_PATH), guarda allí la BD para persistencia.
$envDriver = getenv('DB_DRIVER');
define('DB_DRIVER', $envDriver ?: 'sqlite'); // 'sqlite' o 'mysql'

// Determinar ruta de SQLite (soporta env SQLITE_PATH o Railway Volume)
$sqlitePath = getenv('SQLITE_PATH');
if (!$sqlitePath) {
    $railwayVolume = getenv('RAILWAY_VOLUME_MOUNT_PATH');
    if ($railwayVolume) {
        $sqlitePath = rtrim($railwayVolume, "/\\") . '/asistencia.db';
    } else {
        $sqlitePath = __DIR__ . '/database/asistencia.db';
    }
}
define('SQLITE_FILE', $sqlitePath);

// Clave de acceso del Coordinador (configurable vía variable de entorno en Railway)
define('COORDINADOR_PASSWORD', getenv('COORDINADOR_PASSWORD') ?: '1234');

// Configuración MySQL (opcional)
define('MYSQL_HOST', getenv('MYSQLHOST') ?: 'localhost');
define('MYSQL_PORT', getenv('MYSQLPORT') ?: '3306');
define('MYSQL_DATABASE', getenv('MYSQLDATABASE') ?: 'asistencia_cashea');
define('MYSQL_USER', getenv('MYSQLUSER') ?: 'root');
define('MYSQL_PASS', getenv('MYSQLPASSWORD') ?: '');

// Inicialización de Conexión PDO
function getDBConnection() {
    static $pdo = null;
    if ($pdo !== null) {
        return $pdo;
    }

    try {
        if (DB_DRIVER === 'sqlite') {
            $dbDir = dirname(SQLITE_FILE);
            if (!is_dir($dbDir)) {
                mkdir($dbDir, 0777, true);
            }
            $pdo = new PDO('sqlite:' . SQLITE_FILE);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            $pdo->exec('PRAGMA foreign_keys = ON;');
        } else {
            $dsn = "mysql:host=" . MYSQL_HOST . ";port=" . MYSQL_PORT . ";dbname=" . MYSQL_DATABASE . ";charset=utf8mb4";
            $pdo = new PDO($dsn, MYSQL_USER, MYSQL_PASS);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        }
    } catch (PDOException $e) {
        die(json_encode([
            'status' => 'error',
            'message' => 'Error de conexión a la base de datos: ' . $e->getMessage()
        ]));
    }

    return $pdo;
}

// Helper para responder JSON
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    exit;
}

// Helper para calcular antigüedad en formato "X meses , Y días"
function calcularAntiguedad($fechaIngreso, $fechaReferencia = null) {
    if (!$fechaIngreso) return '0 meses , 0 días';
    $ref = $fechaReferencia ? new DateTime($fechaReferencia) : new DateTime();
    $ingreso = new DateTime($fechaIngreso);
    if ($ingreso > $ref) return '0 meses , 0 días';
    
    $diff = $ingreso->diff($ref);
    $mesesTotales = ($diff->y * 12) + $diff->m;
    return "{$mesesTotales} meses , {$diff->d} días.";
}

// Helper para calcular días transcurridos en transición de ATI a Pagos
function calcularDiasTransicion($fechaInicio, $fechaReferencia = null) {
    if (!$fechaInicio) return 0;
    $ref = $fechaReferencia ? new DateTime($fechaReferencia) : new DateTime();
    $inicio = new DateTime($fechaInicio);
    if ($inicio > $ref) return 0;
    $diff = $inicio->diff($ref);
    return $diff->days;
}

// Helper para actualizar automáticamente analistas de "Nuevo Ingreso" a "Regular" tras 30 días continuos
function actualizarEstadosAutomaticos($pdo) {
    $limiteFecha = date('Y-m-d', strtotime('-30 days'));
    // Analistas que tienen 30 días continuos o más desde su fecha de ingreso y aún están en 'Nuevo Ingreso'
    $stmt = $pdo->prepare("
        UPDATE analistas 
        SET estado = 'Regular' 
        WHERE estado = 'Nuevo Ingreso' 
          AND fecha_ingreso <= ?
    ");
    $stmt->execute([$limiteFecha]);
}


// Helper para calcular si una fecha es Día Libre (DL) según la rotación del analista
function esDiaLibreSegunRotacion($rotacion, $fecha) {
    // 1 (Lun), 2 (Mar), 3 (Mié), 4 (Jue), 5 (Vie), 6 (Sáb), 7 (Dom)
    $diaSemanaNumero = intval(date('N', strtotime($fecha)));
    $rot = strtoupper(str_replace(' ', '', $rotacion));

    switch ($rot) {
        case 'L-V': // Trabaja Lun a Vie -> Libre Sáb (6) y Dom (7)
            return ($diaSemanaNumero === 6 || $diaSemanaNumero === 7);
        case 'M-S': // Trabaja Mar a Sáb -> Libre Dom (7) y Lun (1)
            return ($diaSemanaNumero === 7 || $diaSemanaNumero === 1);
        case 'J-L': // Trabaja Jue a Lun -> Libre Mar (2) y Mié (3)
            return ($diaSemanaNumero === 2 || $diaSemanaNumero === 3);
        case 'V-M': // Trabaja Vie a Mar -> Libre Mié (3) y Jue (4)
            return ($diaSemanaNumero === 3 || $diaSemanaNumero === 4);
        case 'M-D': // Trabaja Mié a Dom -> Libre Lun (1) y Mar (2)
            return ($diaSemanaNumero === 1 || $diaSemanaNumero === 2);
        case 'D-J': // Trabaja Dom a Jue -> Libre Vie (5) y Sáb (6)
            return ($diaSemanaNumero === 5 || $diaSemanaNumero === 6);
        case 'S-M': // Trabaja Sáb a Mié -> Libre Jue (4) y Vie (5)
            return ($diaSemanaNumero === 4 || $diaSemanaNumero === 5);
        default:
            return ($diaSemanaNumero === 6 || $diaSemanaNumero === 7);
    }
}

// ==========================================
// AUTENTICACIÓN, ROLES Y USUARIOS
// ==========================================

function esAdminOCoordinador($rol = null) {
    $r = $rol ?? ($_SESSION['current_role'] ?? '');
    return in_array($r, ['admin', 'coordinador'], true);
}

function esAdmin($rol = null) {
    $r = $rol ?? ($_SESSION['current_role'] ?? '');
    return ($r === 'admin');
}

function requireAuth($isApi = false) {
    if (php_sapi_name() === 'cli') {
        return;
    }
    if (empty($_SESSION['user_id'])) {
        if ($isApi) {
            jsonResponse(['status' => 'error', 'message' => 'Sesión expirada o no iniciada. Por favor inicie sesión.'], 401);
        } else {
            header('Location: login.php');
            exit;
        }
    }
}

function requireAdminOrCoordinador($isApi = false) {
    requireAuth($isApi);
    if (php_sapi_name() === 'cli') {
        return;
    }
    if (!esAdminOCoordinador()) {
        if ($isApi) {
            jsonResponse(['status' => 'error', 'message' => 'Acceso restringido. Requiere rol Administrador o Coordinador.'], 403);
        } else {
            header('Location: index.php');
            exit;
        }
    }
}

/**
 * Convierte "Nombre Apellido" en username "nombre.apellido" sin tildes ni caracteres especiales
 */
function generarUsernameSupervisor($nombreCompleto) {
    $mapa = [
        'á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n',
        'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ü' => 'u', 'Ñ' => 'n'
    ];
    $limpio = strtr(trim($nombreCompleto), $mapa);
    $limpio = strtolower($limpio);
    $limpio = str_replace(["'", "`", "’"], '', $limpio);
    $limpio = preg_replace('/[^a-z0-9\s]/', ' ', $limpio);
    $partes = array_values(array_filter(preg_split('/\s+/', trim($limpio))));

    if (count($partes) >= 2) {
        return $partes[0] . '.' . $partes[1];
    }
    return $partes[0] ?? 'supervisor';
}

/**
 * Crea automáticamente una cuenta de usuario para un supervisor (si aún no existe)
 */
function crearUsuarioParaSupervisor($pdo, $supervisorId, $nombreSupervisor, $claveDefault = '1234') {
    if (!$supervisorId || !$nombreSupervisor) return null;

    // Verificar si ya tiene usuario asignado a ese supervisor_id
    $stmtEx = $pdo->prepare("SELECT id, username FROM usuarios WHERE supervisor_id = ?");
    $stmtEx->execute([$supervisorId]);
    $existente = $stmtEx->fetch();
    if ($existente) {
        return $existente['username'];
    }

    $baseUsername = generarUsernameSupervisor($nombreSupervisor);
    $username = $baseUsername;
    $sufijo = 2;

    $stmtCheck = $pdo->prepare("SELECT id FROM usuarios WHERE username = ?");
    while (true) {
        $stmtCheck->execute([$username]);
        if (!$stmtCheck->fetch()) {
            break;
        }
        $username = $baseUsername . $sufijo;
        $sufijo++;
    }

    $hash = password_hash($claveDefault, PASSWORD_DEFAULT);
    $stmtIns = $pdo->prepare("
        INSERT INTO usuarios (username, nombre, rol, supervisor_id, password, activo)
        VALUES (?, ?, 'supervisor', ?, ?, 1)
    ");
    $stmtIns->execute([$username, $nombreSupervisor, $supervisorId, $hash]);
    return $username;
}

/**
 * Garantiza que existan los usuarios base (admin, coordinadores y supervisores activos) sin sobrescribir contraseñas existentes
 */
function sincronizarUsuariosPorDefecto($pdo) {
    $usuariosFijos = [
        ['admin', 'Administrador General', 'admin', 'admin'],
        ['ivan.rodriguez', 'Ivan Rodriguez', 'coordinador', '1234'],
        ['ricardo.rodriguez', 'Ricardo Rodriguez', 'coordinador', '1234'],
    ];

    $stmtCheck = $pdo->prepare("SELECT id FROM usuarios WHERE username = ?");
    $stmtIns = $pdo->prepare("
        INSERT INTO usuarios (username, nombre, rol, supervisor_id, password, activo)
        VALUES (?, ?, ?, NULL, ?, 1)
    ");

    foreach ($usuariosFijos as $u) {
        $stmtCheck->execute([$u[0]]);
        if (!$stmtCheck->fetch()) {
            $stmtIns->execute([$u[0], $u[1], $u[2], password_hash($u[3], PASSWORD_DEFAULT)]);
        }
    }

    // Sincronizar todos los supervisores activos con usuario nombre.apellido y clave 1234
    $sups = $pdo->query("SELECT id, nombre FROM supervisores WHERE activo = 1")->fetchAll();
    foreach ($sups as $s) {
        crearUsuarioParaSupervisor($pdo, $s['id'], $s['nombre'], '1234');
    }
}
