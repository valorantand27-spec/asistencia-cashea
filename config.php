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
