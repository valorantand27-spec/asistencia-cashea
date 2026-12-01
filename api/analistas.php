<?php
/**
 * api/analistas.php - Gestión de analistas, Transición ATI a Pagos, Carga Masiva y Plantilla
 */
require_once __DIR__ . '/../config.php';
requireAuth(true);

$pdo = getDBConnection();
actualizarEstadosAutomaticos($pdo);

$action = $_REQUEST['action'] ?? 'list';

if ($action === 'list') {
    $parseMulti = function($val) {
        if (empty($val)) return [];
        if (is_array($val)) return array_values(array_filter(array_map('trim', $val)));
        $parts = explode(',', strval($val));
        return array_values(array_filter(array_map('trim', $parts)));
    };

    $rawSup = $_GET['supervisor_id'] ?? ($_GET['supervisores'] ?? '');
    $supervisorIds = array_values(array_filter(array_map('intval', $parseMulti($rawSup)), function($id) { return $id > 0; }));

    $rawEst = $_GET['estado'] ?? ($_GET['estados'] ?? '');
    $estados = $parseMulti($rawEst);

    $rawHor = $_GET['horario'] ?? ($_GET['horarios'] ?? '');
    $horarios = $parseMulti($rawHor);

    $rawRot = $_GET['rotacion'] ?? ($_GET['rotaciones'] ?? '');
    $rotaciones = $parseMulti($rawRot);

    $filtroTransicion = isset($_GET['transicion_ati']) && $_GET['transicion_ati'] !== '' ? trim($_GET['transicion_ati']) : null;
    $busqueda = isset($_GET['busqueda']) && $_GET['busqueda'] !== '' ? trim($_GET['busqueda']) : null;

    $where = ["1=1"];
    $params = [];

    if (!empty($supervisorIds)) {
        $placeholders = implode(',', array_fill(0, count($supervisorIds), '?'));
        $where[] = "a.supervisor_id IN ($placeholders)";
        foreach ($supervisorIds as $sid) {
            $params[] = $sid;
        }
    }
    if (!empty($estados)) {
        $placeholders = implode(',', array_fill(0, count($estados), '?'));
        $where[] = "a.estado IN ($placeholders)";
        foreach ($estados as $e) {
            $params[] = $e;
        }
    }
    if (!empty($horarios)) {
        $placeholders = implode(',', array_fill(0, count($horarios), '?'));
        $where[] = "a.horario IN ($placeholders)";
        foreach ($horarios as $h) {
            $params[] = $h;
        }
    }
    if (!empty($rotaciones)) {
        $placeholders = implode(',', array_fill(0, count($rotaciones), '?'));
        $where[] = "a.rotacion IN ($placeholders)";
        foreach ($rotaciones as $r) {
            $params[] = $r;
        }
    }
    if ($filtroTransicion !== null) {
        if ($filtroTransicion === '1') {
            $where[] = "a.en_transicion_ati = 1";
        } elseif ($filtroTransicion === 'carta_pendiente') {
            $where[] = "a.en_transicion_ati = 1 AND a.carta_transicion_enviada = 0";
        } elseif ($filtroTransicion === 'carta_enviada') {
            $where[] = "a.en_transicion_ati = 1 AND a.carta_transicion_enviada = 1";
        }
    }
    if ($busqueda !== null) {
        $where[] = "(a.nombres LIKE ? OR a.apellidos LIKE ? OR a.cedula LIKE ? OR a.correo LIKE ? OR a.id_intercom LIKE ?)";
        $term = "%{$busqueda}%";
        $params[] = $term; $params[] = $term; $params[] = $term; $params[] = $term; $params[] = $term;
    }

    $sql = "
        SELECT a.*, s.nombre AS supervisor_nombre
        FROM analistas a
        LEFT JOIN supervisores s ON a.supervisor_id = s.id
        WHERE " . implode(" AND ", $where) . "
        ORDER BY a.id ASC
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $analistas = $stmt->fetchAll();

    foreach ($analistas as &$a) {
        $a['antiguedad'] = calcularAntiguedad($a['fecha_ingreso']);
        $a['en_transicion_ati'] = intval($a['en_transicion_ati'] ?? 0);
        $a['carta_transicion_enviada'] = intval($a['carta_transicion_enviada'] ?? 0);
        $fechaRefTrans = $a['fecha_inicio_transicion'] ?: $a['fecha_ingreso'];
        $a['dias_transicion'] = $a['en_transicion_ati'] ? calcularDiasTransicion($fechaRefTrans) : 0;
    }

    jsonResponse([
        'status' => 'success',
        'data' => $analistas,
        'total' => count($analistas)
    ]);
}

if ($action === 'create') {
    requireAdminOrCoordinador(true);
    $cedula = trim($_POST['cedula'] ?? '');
    $nombres = strtoupper(trim($_POST['nombres'] ?? ''));
    $apellidos = strtoupper(trim($_POST['apellidos'] ?? ''));
    $correo = trim($_POST['correo'] ?? '');
    $idIntercom = trim($_POST['id_intercom'] ?? '');
    $fechaIngreso = trim($_POST['fecha_ingreso'] ?? date('Y-m-d'));
    $fechaCulminacion = !empty($_POST['fecha_culminacion']) ? trim($_POST['fecha_culminacion']) : null;
    $rotacion = trim($_POST['rotacion'] ?? 'L - V');
    $horario = trim($_POST['horario'] ?? '8:00am a 5:00pm');
    $supervisorId = !empty($_POST['supervisor_id']) ? intval($_POST['supervisor_id']) : null;
    $estado = trim($_POST['estado'] ?? 'Nuevo Ingreso');

    // Campos de transición ATI
    $enTransicionAti = isset($_POST['en_transicion_ati']) ? intval($_POST['en_transicion_ati']) : 0;
    $fechaInicioTransicion = !empty($_POST['fecha_inicio_transicion']) ? trim($_POST['fecha_inicio_transicion']) : ($enTransicionAti ? $fechaIngreso : null);
    $cartaTransicionEnviada = isset($_POST['carta_transicion_enviada']) ? intval($_POST['carta_transicion_enviada']) : 0;
    $fechaCartaTransicion = !empty($_POST['fecha_carta_transicion']) ? trim($_POST['fecha_carta_transicion']) : null;

    if (!$cedula || !$nombres || !$apellidos) {
        jsonResponse(['status' => 'error', 'message' => 'Cédula, nombres y apellidos son requeridos.'], 400);
    }

    // Verificar si cédula ya existe
    $stmtCheck = $pdo->prepare("SELECT id FROM analistas WHERE cedula = ?");
    $stmtCheck->execute([$cedula]);
    if ($stmtCheck->fetch()) {
        jsonResponse(['status' => 'error', 'message' => "La cédula {$cedula} ya se encuentra registrada."], 409);
    }

    // REGLA: Paso a Regular automático tras 30 días continuos de ingreso
    $diasDesdeIngreso = (strtotime(date('Y-m-d')) - strtotime($fechaIngreso)) / (60 * 60 * 24);
    if ($diasDesdeIngreso >= 30 && $estado === 'Nuevo Ingreso') {
        $estado = 'Regular';
    }

    $stmt = $pdo->prepare("
        INSERT INTO analistas (
            supervisor_id, cedula, nombres, apellidos, correo, id_intercom, 
            fecha_ingreso, fecha_culminacion, rotacion, horario, estado,
            en_transicion_ati, fecha_inicio_transicion, carta_transicion_enviada, fecha_carta_transicion
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $supervisorId, $cedula, $nombres, $apellidos, $correo, $idIntercom, 
        $fechaIngreso, $fechaCulminacion, $rotacion, $horario, $estado,
        $enTransicionAti, $fechaInicioTransicion, $cartaTransicionEnviada, $fechaCartaTransicion
    ]);
    $nuevoId = $pdo->lastInsertId();

    if ($estado === 'Egreso') {
        $fechaEgr = $fechaCulminacion ?: date('Y-m-d');
        aplicarEgresoYMarcarR($pdo, $nuevoId, $fechaEgr, 'Egreso registrado al crear');
    }

    jsonResponse([
        'status' => 'success',
        'message' => 'Analista registrado exitosamente.',
        'analista_id' => $nuevoId
    ]);
}

if ($action === 'update') {
    requireAdminOrCoordinador(true);
    $id = intval($_POST['id'] ?? 0);
    $cedula = trim($_POST['cedula'] ?? '');
    $nombres = strtoupper(trim($_POST['nombres'] ?? ''));
    $apellidos = strtoupper(trim($_POST['apellidos'] ?? ''));
    $correo = trim($_POST['correo'] ?? '');
    $idIntercom = trim($_POST['id_intercom'] ?? '');
    $fechaIngreso = trim($_POST['fecha_ingreso'] ?? '');
    $fechaCulminacion = !empty($_POST['fecha_culminacion']) ? trim($_POST['fecha_culminacion']) : null;
    $rotacion = trim($_POST['rotacion'] ?? '');
    $horario = trim($_POST['horario'] ?? '');
    $supervisorId = !empty($_POST['supervisor_id']) ? intval($_POST['supervisor_id']) : null;
    $estado = trim($_POST['estado'] ?? '');

    // Campos de transición ATI
    $enTransicionAti = isset($_POST['en_transicion_ati']) ? intval($_POST['en_transicion_ati']) : 0;
    $fechaInicioTransicion = !empty($_POST['fecha_inicio_transicion']) ? trim($_POST['fecha_inicio_transicion']) : ($enTransicionAti ? $fechaIngreso : null);
    $cartaTransicionEnviada = isset($_POST['carta_transicion_enviada']) ? intval($_POST['carta_transicion_enviada']) : 0;
    $fechaCartaTransicion = !empty($_POST['fecha_carta_transicion']) ? trim($_POST['fecha_carta_transicion']) : null;

    if (!$id || !$cedula || !$nombres || !$apellidos) {
        jsonResponse(['status' => 'error', 'message' => 'Datos incompletos.'], 400);
    }

    $stmtCheck = $pdo->prepare("SELECT id FROM analistas WHERE cedula = ? AND id != ?");
    $stmtCheck->execute([$cedula, $id]);
    if ($stmtCheck->fetch()) {
        jsonResponse(['status' => 'error', 'message' => "La cédula {$cedula} pertenece a otro analista."], 409);
    }

    $stmtEstadoAnt = $pdo->prepare("SELECT estado, fecha_egreso FROM analistas WHERE id = ?");
    $stmtEstadoAnt->execute([$id]);
    $estadoAnteriorRow = $stmtEstadoAnt->fetch();

    // REGLA: Paso a Regular automático tras 30 días continuos de ingreso
    $diasDesdeIngreso = (strtotime(date('Y-m-d')) - strtotime($fechaIngreso)) / (60 * 60 * 24);
    if ($diasDesdeIngreso >= 30 && $estado === 'Nuevo Ingreso') {
        $estado = 'Regular';
    }

    $stmt = $pdo->prepare("
        UPDATE analistas 
        SET supervisor_id = ?, cedula = ?, nombres = ?, apellidos = ?, correo = ?, id_intercom = ?,
            fecha_ingreso = ?, fecha_culminacion = ?, rotacion = ?, horario = ?, estado = ?,
            en_transicion_ati = ?, fecha_inicio_transicion = ?, carta_transicion_enviada = ?, fecha_carta_transicion = ?
        WHERE id = ?
    ");
    $stmt->execute([
        $supervisorId, $cedula, $nombres, $apellidos, $correo, $idIntercom,
        $fechaIngreso, $fechaCulminacion, $rotacion, $horario, $estado,
        $enTransicionAti, $fechaInicioTransicion, $cartaTransicionEnviada, $fechaCartaTransicion, $id
    ]);

    if ($estado === 'Egreso' && (($estadoAnteriorRow['estado'] ?? '') !== 'Egreso' || empty($estadoAnteriorRow['fecha_egreso']))) {
        $fechaEgr = !empty($estadoAnteriorRow['fecha_egreso']) ? $estadoAnteriorRow['fecha_egreso'] : ($fechaCulminacion ?: date('Y-m-d'));
        aplicarEgresoYMarcarR($pdo, $id, $fechaEgr, 'Egreso actualizado en ficha');
    }

    jsonResponse(['status' => 'success', 'message' => 'Analista actualizado correctamente.']);
}

/**
 * Helper compartido para registrar egreso y rellenar automáticamente 'R' hasta fin de mes
 */
function aplicarEgresoYMarcarR($pdo, $id, $fechaEgreso, $motivoEgreso = 'Retiro') {
    $stmt = $pdo->prepare("
        UPDATE analistas 
        SET estado = 'Egreso', fecha_egreso = ?, motivo_egreso = ?
        WHERE id = ?
    ");
    $stmt->execute([$fechaEgreso, $motivoEgreso, $id]);

    $dateObj = new DateTime($fechaEgreso);
    $anio = intval($dateObj->format('Y'));
    $mes = intval($dateObj->format('m'));
    $diaInicio = intval($dateObj->format('d'));
    $diasEnMes = cal_days_in_month(CAL_GREGORIAN, $mes, $anio);

    $userId = $_SESSION['user_id'] ?? null;
    $rolAudit = $_SESSION['current_role'] ?? 'coordinador';
    $nomAudit = !empty($_SESSION['usuario_nombre'])
        ? $_SESSION['usuario_nombre'] . (!empty($_SESSION['usuario_username']) ? " (@{$_SESSION['usuario_username']})" : '')
        : 'Coordinador';

    $stmtPrev = $pdo->prepare("SELECT codigo, comentario FROM asistencias WHERE analista_id = ? AND fecha = ?");
    $stmtR = $pdo->prepare("
        INSERT INTO asistencias (analista_id, fecha, codigo, correo_enviado, comentario, updated_by, updated_at)
        VALUES (?, ?, 'R', 1, 'Egreso de la empresa', ?, CURRENT_TIMESTAMP)
        ON CONFLICT(analista_id, fecha) DO UPDATE SET
            codigo = 'R',
            correo_enviado = 1,
            comentario = 'Egreso de la empresa',
            updated_by = excluded.updated_by,
            updated_at = CURRENT_TIMESTAMP
    ");
    $stmtAudit = $pdo->prepare("
        INSERT INTO auditoria_asistencias (analista_id, fecha_asistencia, codigo_anterior, codigo_nuevo, comentario_anterior, comentario_nuevo, usuario_rol, usuario_nombre, origen, detalles, created_at)
        VALUES (?, ?, ?, 'R', ?, 'Egreso de la empresa', ?, ?, 'egreso', ?, CURRENT_TIMESTAMP)
    ");

    for ($d = $diaInicio; $d <= $diasEnMes; $d++) {
        $fechaR = sprintf("%04d-%02d-%02d", $anio, $mes, $d);
        $stmtPrev->execute([$id, $fechaR]);
        $prev = $stmtPrev->fetch();
        $stmtR->execute([$id, $fechaR, $userId]);
        try {
            $stmtAudit->execute([
                $id, $fechaR, $prev['codigo'] ?? null, $prev['comentario'] ?? null,
                $rolAudit, $nomAudit, "Egreso: {$motivoEgreso}"
            ]);
        } catch (Exception $e) {}
    }
}

if ($action === 'confirmar_carta_transicion') {
    $id = intval($_POST['id'] ?? 0);
    $enviada = isset($_POST['enviada']) ? intval($_POST['enviada']) : 1;
    $fechaCarta = !empty($_POST['fecha_carta']) ? trim($_POST['fecha_carta']) : date('Y-m-d');

    if (!$id) {
        jsonResponse(['status' => 'error', 'message' => 'ID de analista requerido.'], 400);
    }

    $stmt = $pdo->prepare("
        UPDATE analistas 
        SET carta_transicion_enviada = ?, fecha_carta_transicion = ?
        WHERE id = ?
    ");
    $stmt->execute([$enviada, $enviada ? $fechaCarta : null, $id]);

    jsonResponse([
        'status' => 'success',
        'message' => $enviada ? 'Carta de transición ATI registrada como enviada.' : 'Estado de carta actualizado a pendiente.'
    ]);
}

if ($action === 'marcar_egreso') {
    requireAdminOrCoordinador(true);
    $id = intval($_POST['id'] ?? 0);
    $fechaEgreso = trim($_POST['fecha_egreso'] ?? date('Y-m-d'));
    $motivoEgreso = trim($_POST['motivo_egreso'] ?? 'Retiro');

    if (!$id || !$fechaEgreso) {
        jsonResponse(['status' => 'error', 'message' => 'ID y fecha de egreso requeridos.'], 400);
    }

    aplicarEgresoYMarcarR($pdo, $id, $fechaEgreso, $motivoEgreso);

    jsonResponse([
        'status' => 'success',
        'message' => "Analista marcado como Egreso y código 'R' asignado en todos los días restantes del mes."
    ]);
}

// Descargar plantilla CSV / Excel de ejemplo para Carga Masiva
if ($action === 'descargar_plantilla') {
    $filename = "plantilla_carga_masiva_analistas_" . date('Ymd') . ".csv";
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    $out = fopen('php://output', 'w');
    // Escribir BOM para Excel reconozca tildes y caracteres en español correctamente
    fputs($out, "\xEF\xBB\xBF");

    // Encabezados
    fputcsv($out, [
        'Supervisor',
        'Cedula',
        'Nombres',
        'Apellidos',
        'Correo',
        'ID_Intercom',
        'Rotacion',
        'Horario',
        'Fecha_Ingreso',
        'Fecha_Culminacion',
        'Transicion_ATI',
        'Carta_Enviada'
    ], ';');

    // Ejemplos
    fputcsv($out, [
        'Yamileth Garrido',
        '26159641',
        'GENESIS YUBISAY',
        'CELIS RUIZ',
        'genesiscelis@cashea.app',
        '8993910',
        'L - V',
        '9:00am a 6:00pm',
        '2026-11-01',
        '2027-05-05',
        'SI',
        'NO'
    ], ';');

    fputcsv($out, [
        'Anderson Rey',
        '30513924',
        'ANGELY LIUZMAR',
        'TARAZONA SUAREZ',
        'angelytarazona@cashea.app',
        '10189050',
        'M - S',
        '8:00am a 5:00pm',
        '2026-10-15',
        '2027-04-15',
        'NO',
        'NO'
    ], ';');

    fclose($out);
    exit;
}

// Procesar Carga Masiva (por archivo CSV o datos pegados en texto)
if ($action === 'carga_masiva') {
    requireAdminOrCoordinador(true);
    $rawContent = '';

    if (isset($_FILES['archivo']) && is_uploaded_file($_FILES['archivo']['tmp_name'])) {
        $rawContent = file_get_contents($_FILES['archivo']['tmp_name']);
    } elseif (!empty($_POST['data_raw'])) {
        $rawContent = $_POST['data_raw'];
    }

    if (empty(trim($rawContent))) {
        jsonResponse(['status' => 'error', 'message' => 'No se recibieron datos para importar.'], 400);
    }

    // Remover posible BOM UTF-8
    $rawContent = preg_replace('/^\xEF\xBB\xBF/', '', $rawContent);

    // Dividir en líneas
    $lineas = preg_split('/\r\n|\r|\n/', trim($rawContent));
    if (count($lineas) < 2) {
        jsonResponse(['status' => 'error', 'message' => 'El archivo o texto debe contener al menos la cabecera y una fila de datos.'], 422);
    }

    // Detectar delimitador (tabulador, punto y coma, o coma)
    $primeraLinea = $lineas[0];
    $delimitador = ',';
    if (strpos($primeraLinea, "\t") !== false) {
        $delimitador = "\t";
    } elseif (strpos($primeraLinea, ';') !== false) {
        $delimitador = ';';
    }

    // Mapear supervisores existentes para lookup rápido por nombre
    $stmtSup = $pdo->query("SELECT id, LOWER(nombre) as nom_lower FROM supervisores WHERE activo = 1");
    $supervisoresMap = [];
    foreach ($stmtSup->fetchAll() as $sRow) {
        $supervisoresMap[$sRow['nom_lower']] = $sRow['id'];
    }

    $stmtInsertSup = $pdo->prepare("INSERT INTO supervisores (nombre, activo) VALUES (?, 1)");
    $stmtCheckCedula = $pdo->prepare("SELECT id FROM analistas WHERE cedula = ?");
    
    $stmtInsertAna = $pdo->prepare("
        INSERT INTO analistas (
            supervisor_id, cedula, nombres, apellidos, correo, id_intercom, 
            fecha_ingreso, fecha_culminacion, rotacion, horario, estado,
            en_transicion_ati, fecha_inicio_transicion, carta_transicion_enviada
        )
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");

    $stmtUpdateAna = $pdo->prepare("
        UPDATE analistas SET
            supervisor_id = ?, nombres = ?, apellidos = ?, correo = ?, id_intercom = ?,
            fecha_ingreso = ?, fecha_culminacion = ?, rotacion = ?, horario = ?, estado = ?,
            en_transicion_ati = ?, fecha_inicio_transicion = ?, carta_transicion_enviada = ?
        WHERE id = ?
    ");

    $creados = 0;
    $actualizados = 0;
    $errores = [];

    // Omitir cabecera (índice 0)
    for ($i = 1; $i < count($lineas); $i++) {
        $linea = trim($lineas[$i]);
        if (empty($linea)) continue;

        $cols = str_getcsv($linea, $delimitador);
        if (count($cols) < 3) {
            $errores[] = "Línea " . ($i + 1) . ": Columnas insuficientes.";
            continue;
        }

        // Extracción de columnas
        $nomSupervisor = trim($cols[0] ?? '');
        $cedula = trim($cols[1] ?? '');
        $nombres = strtoupper(trim($cols[2] ?? ''));
        $apellidos = strtoupper(trim($cols[3] ?? ''));
        $correo = trim($cols[4] ?? '');
        $idIntercom = trim($cols[5] ?? '');
        $rotacion = !empty($cols[6]) ? trim($cols[6]) : 'L - V';
        $horario = !empty($cols[7]) ? trim($cols[7]) : '9:00am a 6:00pm';
        $fechaIngreso = !empty($cols[8]) ? trim($cols[8]) : date('Y-m-d');
        $fechaCulminacion = !empty($cols[9]) ? trim($cols[9]) : null;
        $strTransicion = strtoupper(trim($cols[10] ?? 'NO'));
        $strCarta = strtoupper(trim($cols[11] ?? 'NO'));

        if (!$cedula || !$nombres) {
            $errores[] = "Línea " . ($i + 1) . ": Cédula o Nombres vacíos.";
            continue;
        }

        // Normalizar fecha de ingreso (ej: DD/MM/YYYY a YYYY-MM-DD)
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $fechaIngreso, $matches)) {
            $fechaIngreso = sprintf("%04d-%02d-%02d", $matches[3], $matches[2], $matches[1]);
        }
        if ($fechaCulminacion && preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $fechaCulminacion, $matches)) {
            $fechaCulminacion = sprintf("%04d-%02d-%02d", $matches[3], $matches[2], $matches[1]);
        }

        // Supervisor ID
        $supervisorId = null;
        if (!empty($nomSupervisor)) {
            $nomKey = strtolower($nomSupervisor);
            if (isset($supervisoresMap[$nomKey])) {
                $supervisorId = $supervisoresMap[$nomKey];
            } else {
                // Crear supervisor automáticamente si no existía + crear su usuario nombre.apellido
                $stmtInsertSup->execute([$nomSupervisor]);
                $supervisorId = $pdo->lastInsertId();
                $supervisoresMap[$nomKey] = $supervisorId;
                crearUsuarioParaSupervisor($pdo, $supervisorId, $nomSupervisor, '1234');
            }
        }

        // Transición ATI flags
        $enTransicionAti = ($strTransicion === 'SI' || $strTransicion === 'S' || $strTransicion === '1' || $strTransicion === 'TRUE') ? 1 : 0;
        $cartaEnviada = ($strCarta === 'SI' || $strCarta === 'S' || $strCarta === '1' || $strCarta === 'TRUE') ? 1 : 0;
        $fechaInicioTransicion = $enTransicionAti ? $fechaIngreso : null;

        // Estado: aplicar regla de 30 días continuos
        $diasDesdeIngreso = (strtotime(date('Y-m-d')) - strtotime($fechaIngreso)) / 86400;
        $estado = ($diasDesdeIngreso >= 30) ? 'Regular' : 'Nuevo Ingreso';

        // Verificar si existe analista por cédula
        $stmtCheckCedula->execute([$cedula]);
        $existente = $stmtCheckCedula->fetch();

        if ($existente) {
            $stmtUpdateAna->execute([
                $supervisorId, $nombres, $apellidos, $correo, $idIntercom,
                $fechaIngreso, $fechaCulminacion, $rotacion, $horario, $estado,
                $enTransicionAti, $fechaInicioTransicion, $cartaEnviada,
                $existente['id']
            ]);
            $actualizados++;
        } else {
            $stmtInsertAna->execute([
                $supervisorId, $cedula, $nombres, $apellidos, $correo, $idIntercom,
                $fechaIngreso, $fechaCulminacion, $rotacion, $horario, $estado,
                $enTransicionAti, $fechaInicioTransicion, $cartaEnviada
            ]);
            $creados++;
        }
    }

    jsonResponse([
        'status' => 'success',
        'message' => "Carga masiva procesada: {$creados} analistas nuevos registrados y {$actualizados} actualizados.",
        'creados' => $creados,
        'actualizados' => $actualizados,
        'errores' => $errores
    ]);
}

jsonResponse(['status' => 'error', 'message' => 'Acción no válida.'], 404);
