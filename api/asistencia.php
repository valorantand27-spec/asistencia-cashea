<?php
/**
 * api/asistencia.php - Endpoint para gestión de matriz de asistencia
 */
require_once __DIR__ . '/../config.php';
requireAuth(true);

$pdo = getDBConnection();
actualizarEstadosAutomaticos($pdo);

$action = $_REQUEST['action'] ?? 'get_mes';

if ($action === 'get_mes') {
    $anio = isset($_GET['anio']) ? intval($_GET['anio']) : intval(date('Y'));
    $mes = isset($_GET['mes']) ? intval($_GET['mes']) : intval(date('m'));
    
    // Filtros opcionales (soportan selección única o múltiple por array o valores separados por coma)
    $parseMulti = function($val) {
        if (empty($val)) return [];
        if (is_array($val)) return array_values(array_filter(array_map('trim', $val)));
        $parts = explode(',', strval($val));
        return array_values(array_filter(array_map('trim', $parts)));
    };

    $rawSup = $_GET['supervisor_id'] ?? ($_GET['supervisores'] ?? '');
    $supervisorIds = array_values(array_filter(array_map('intval', $parseMulti($rawSup)), function($id) { return $id > 0; }));

    $rawHor = $_GET['horario'] ?? ($_GET['horarios'] ?? '');
    $horarios = $parseMulti($rawHor);

    $rawRot = $_GET['rotacion'] ?? ($_GET['rotaciones'] ?? '');
    $rotaciones = $parseMulti($rawRot);

    $rawEst = $_GET['estado'] ?? ($_GET['estados'] ?? '');
    $estados = $parseMulti($rawEst);

    $busqueda = isset($_GET['busqueda']) && $_GET['busqueda'] !== '' ? trim($_GET['busqueda']) : null;

    // Calcular días del mes
    $diasEnMes = cal_days_in_month(CAL_GREGORIAN, $mes, $anio);
    $diasHeader = [];
    $diasSemanaNom = ['1' => 'Lun', '2' => 'Mar', '3' => 'Mié', '4' => 'Jue', '5' => 'Vie', '6' => 'Sáb', '7' => 'Dom'];
    $mesesNom = [
        1 => 'Enero', 2 => 'Febrero', 3 => 'Marzo', 4 => 'Abril', 5 => 'Mayo', 6 => 'Junio',
        7 => 'Julio', 8 => 'Agosto', 9 => 'Septiembre', 10 => 'Octubre', 11 => 'Noviembre', 12 => 'Diciembre'
    ];

    for ($d = 1; $d <= $diasEnMes; $d++) {
        $fecha = sprintf("%04d-%02d-%02d", $anio, $mes, $d);
        $w = date('N', strtotime($fecha));
        $diasHeader[] = [
            'dia' => $d,
            'fecha' => $fecha,
            'nombre_dia' => $diasSemanaNom[$w],
            'es_fin_semana' => ($w == 6 || $w == 7)
        ];
    }

    // Consulta de analistas con filtros múltiples
    $where = ["1=1"];
    $params = [];

    if (!empty($supervisorIds)) {
        $placeholders = implode(',', array_fill(0, count($supervisorIds), '?'));
        $where[] = "a.supervisor_id IN ($placeholders)";
        foreach ($supervisorIds as $sid) {
            $params[] = $sid;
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

    if (!empty($estados)) {
        $placeholders = implode(',', array_fill(0, count($estados), '?'));
        $where[] = "a.estado IN ($placeholders)";
        foreach ($estados as $e) {
            $params[] = $e;
        }
    }

    if ($busqueda !== null) {
        $where[] = "(a.nombres LIKE ? OR a.apellidos LIKE ? OR a.cedula LIKE ? OR a.correo LIKE ? OR a.id_intercom LIKE ?)";
        $term = "%{$busqueda}%";
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
        $params[] = $term;
    }

    // Excluir analistas cuyo egreso fue en un mes anterior al mes consultado
    $fechaInicio = sprintf("%04d-%02d-01", $anio, $mes);
    $fechaFin = sprintf("%04d-%02d-%02d", $anio, $mes, $diasEnMes);
    $where[] = "NOT (a.estado = 'Egreso' AND (COALESCE(a.fecha_egreso, a.fecha_culminacion) IS NULL OR COALESCE(a.fecha_egreso, a.fecha_culminacion) < ?))";
    $params[] = $fechaInicio;

    $sqlAnalistas = "
        SELECT a.*, s.nombre AS supervisor_nombre 
        FROM analistas a
        LEFT JOIN supervisores s ON a.supervisor_id = s.id
        WHERE " . implode(" AND ", $where) . "
        ORDER BY a.id ASC
    ";
    $stmt = $pdo->prepare($sqlAnalistas);
    $stmt->execute($params);
    $analistas = $stmt->fetchAll();

    // Obtener asistencias del mes

    $stmtAsis = $pdo->prepare("
        SELECT analista_id, fecha, codigo, correo_enviado, comentario
        FROM asistencias
        WHERE fecha BETWEEN ? AND ?
    ");
    $stmtAsis->execute([$fechaInicio, $fechaFin]);
    $asistenciasRaw = $stmtAsis->fetchAll();

    // Mapear por [analista_id][fecha]
    $asistenciasMap = [];
    foreach ($asistenciasRaw as $as) {
        $asistenciasMap[$as['analista_id']][$as['fecha']] = [
            'codigo' => $as['codigo'],
            'correo_enviado' => intval($as['correo_enviado']),
            'comentario' => $as['comentario'] ?? '',
            'alerta_correo' => ($as['codigo'] === 'J' && intval($as['correo_enviado']) === 0)
        ];
    }

    // Procesar cada analista: conteo de T y detección de 3 E continuas (abandono)
    $analistasProcesados = [];
    foreach ($analistas as $a) {
        $aId = $a['id'];
        $antiguedad = calcularAntiguedad($a['fecha_ingreso']);

        $conteoT = 0;
        $conteoEConsecutivas = 0;
        $maxEConsecutivas = 0;
        $fechasAbandono = [];
        $tempEFechas = [];

        $diasAsistencias = [];
        $fechaEgresoRef = ($a['estado'] === 'Egreso') ? ($a['fecha_egreso'] ?: $a['fecha_culminacion']) : null;

        for ($d = 1; $d <= $diasEnMes; $d++) {
            $fecha = sprintf("%04d-%02d-%02d", $anio, $mes, $d);
            $asData = $asistenciasMap[$aId][$fecha] ?? null;
            $esLibreProgramado = esDiaLibreSegunRotacion($a['rotacion'], $fecha);
            $esDiaPostEgreso = ($fechaEgresoRef && $fecha >= $fechaEgresoRef);

            if ($asData) {
                $cod = $asData['codigo'];
                if ($cod === 'T') {
                    $conteoT++;
                }

                // Detección de DL manual (cambio de día o pago de día)
                if ($cod === 'DL' && !$esLibreProgramado) {
                    $asData['es_dl_manual'] = true;
                    if (intval($asData['correo_enviado']) === 0) {
                        $asData['alerta_correo'] = true;
                    }
                } else {
                    $asData['es_dl_manual'] = false;
                }
                $asData['es_libre_rotacion'] = $esLibreProgramado;

                // Detección de 3 E en días continuos
                if ($cod === 'E') {
                    $conteoEConsecutivas++;
                    $tempEFechas[] = $fecha;
                    if ($conteoEConsecutivas >= 3) {
                        $fechasAbandono = array_unique(array_merge($fechasAbandono ?? [], $tempEFechas));
                    }
                    if ($conteoEConsecutivas > $maxEConsecutivas) {
                        $maxEConsecutivas = $conteoEConsecutivas;
                    }
                } elseif ($cod === 'DL') {
                    // Día libre
                } else {
                    $conteoEConsecutivas = 0;
                    $tempEFechas = [];
                }

                $diasAsistencias[$d] = $asData;
            } else {
                // Si el analista egresó en esta fecha o antes, marcar automático con 'R' hasta fin de mes
                if ($esDiaPostEgreso) {
                    $diasAsistencias[$d] = [
                        'codigo' => 'R',
                        'correo_enviado' => 1,
                        'comentario' => 'Egreso de la empresa',
                        'alerta_correo' => false,
                        'es_dl_manual' => false,
                        'es_libre_rotacion' => false
                    ];
                } elseif ($esLibreProgramado) {
                    // Cálculo automático del DL según la rotación registrada
                    $diasAsistencias[$d] = [
                        'codigo' => 'DL',
                        'correo_enviado' => 1,
                        'comentario' => 'Día Libre programado según rotación',
                        'alerta_correo' => false,
                        'es_dl_manual' => false,
                        'es_libre_rotacion' => true
                    ];
                } else {
                    $diasAsistencias[$d] = [
                        'codigo' => '',
                        'correo_enviado' => 1,
                        'comentario' => '',
                        'alerta_correo' => false,
                        'es_dl_manual' => false,
                        'es_libre_rotacion' => false
                    ];
                }
                $conteoEConsecutivas = 0;
                $tempEFechas = [];
            }
        }

        $analistasProcesados[] = [
            'id' => $a['id'],
            'supervisor_id' => $a['supervisor_id'],
            'supervisor_nombre' => $a['supervisor_nombre'] ?? 'Sin Asignar',
            'cedula' => $a['cedula'],
            'nombres' => $a['nombres'],
            'apellidos' => $a['apellidos'],
            'nombre_completo' => $a['nombres'] . ' ' . $a['apellidos'],
            'correo' => $a['correo'],
            'id_intercom' => $a['id_intercom'],
            'fecha_ingreso' => $a['fecha_ingreso'],
            'fecha_culminacion' => $a['fecha_culminacion'],
            'antiguedad' => $antiguedad,
            'rotacion' => $a['rotacion'],
            'horario' => $a['horario'],
            'estado' => $a['estado'],
            'conteo_t' => $conteoT,
            'escalamiento_t' => ($conteoT >= 3) ? 'amonestacion' : (($conteoT == 2) ? 'alerta' : 'normal'),
            'max_e_consecutivas' => $maxEConsecutivas,
            'alerta_abandono' => ($maxEConsecutivas >= 3),
            'fechas_abandono' => $fechasAbandono,
            'en_transicion_ati' => intval($a['en_transicion_ati'] ?? 0),
            'fecha_inicio_transicion' => $a['fecha_inicio_transicion'] ?? null,
            'carta_transicion_enviada' => intval($a['carta_transicion_enviada'] ?? 0),
            'fecha_carta_transicion' => $a['fecha_carta_transicion'] ?? null,
            'dias_transicion' => intval($a['en_transicion_ati'] ?? 0) ? calcularDiasTransicion($a['fecha_inicio_transicion'] ?: $a['fecha_ingreso']) : 0,
            'asistencias' => $diasAsistencias
        ];
    }

    jsonResponse([
        'status' => 'success',
        'anio' => $anio,
        'mes' => $mes,
        'mes_nombre' => $mesesNom[$mes],
        'dias_en_mes' => $diasEnMes,
        'dias_header' => $diasHeader,
        'analistas' => $analistasProcesados,
        'total_analistas' => count($analistasProcesados)
    ]);
}

/**
 * Helper para registrar en el Historial de Auditoría (Audit Log)
 */
function registrarAuditoria($pdo, $analistaId, $fecha, $codAnt, $codNue, $comAnt, $comNue, $origen = 'modal', $detalles = null) {
    if ($codAnt === $codNue && $comAnt === $comNue) {
        return; // No hubo alteración
    }
    $rol = $_SESSION['current_role'] ?? 'supervisor';
    if (!empty($_SESSION['usuario_nombre'])) {
        $nombre = $_SESSION['usuario_nombre'] . (!empty($_SESSION['usuario_username']) ? " (@{$_SESSION['usuario_username']})" : '');
    } else {
        $nombre = ($rol === 'coordinador') ? 'Coordinador General' : 'Supervisor Operativo';
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO auditoria_asistencias (analista_id, fecha_asistencia, codigo_anterior, codigo_nuevo, comentario_anterior, comentario_nuevo, usuario_rol, usuario_nombre, origen, detalles, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
        ");
        $stmt->execute([
            $analistaId, $fecha, $codAnt, $codNue, $comAnt, $comNue, $rol, $nombre, $origen, $detalles
        ]);
    } catch (Exception $e) {
        // En caso de fallo en auditoría, no interrumpir flujo
    }
}

if ($action === 'guardar_asistencia' || $action === 'eliminar_asistencia') {
    $analistaId = intval($_POST['analista_id'] ?? 0);
    $fecha = trim($_POST['fecha'] ?? '');
    $codigo = ($action === 'eliminar_asistencia') ? '' : strtoupper(trim($_POST['codigo'] ?? ''));
    $correoEnviado = isset($_POST['correo_enviado']) ? intval($_POST['correo_enviado']) : 0;
    $comentario = trim($_POST['comentario'] ?? '');
    $origen = trim($_POST['origen'] ?? 'modal');

    if (!$analistaId || !$fecha) {
        jsonResponse(['status' => 'error', 'message' => 'Faltan parámetros obligatorios (analista y fecha).'], 400);
    }

    // Consultar estado previo para auditoría
    $stmtPrev = $pdo->prepare("SELECT codigo, comentario FROM asistencias WHERE analista_id = ? AND fecha = ?");
    $stmtPrev->execute([$analistaId, $fecha]);
    $prev = $stmtPrev->fetch();
    $codAnt = $prev['codigo'] ?? null;
    $comAnt = $prev['comentario'] ?? null;

    // Si el código viene vacío o se solicitó eliminar -> borrar el registro para corregir errores de tipeo
    if ($codigo === '') {
        $stmtDel = $pdo->prepare("DELETE FROM asistencias WHERE analista_id = ? AND fecha = ?");
        $stmtDel->execute([$analistaId, $fecha]);

        if ($prev) {
            registrarAuditoria($pdo, $analistaId, $fecha, $codAnt, null, $comAnt, null, $origen, 'Registro de asistencia eliminado');
        }

        jsonResponse([
            'status' => 'success',
            'message' => 'Registro de asistencia eliminado correctamente.',
            'deleted' => true,
            'data' => [
                'analista_id' => $analistaId,
                'fecha' => $fecha,
                'codigo' => ''
            ]
        ]);
    }

    // Obtener rotación del analista para validar si el DL es automático o manual
    $stmtRot = $pdo->prepare("SELECT rotacion FROM analistas WHERE id = ?");
    $stmtRot->execute([$analistaId]);
    $rotacion = $stmtRot->fetch()['rotacion'] ?? 'L - V';
    $esLibreProgramado = esDiaLibreSegunRotacion($rotacion, $fecha);

    // Validación de DL manual (cambio de día o pago de día)
    if ($codigo === 'DL' && !$esLibreProgramado) {
        if (empty($comentario)) {
            jsonResponse(['status' => 'error', 'message' => 'Al colocar un DL manual (cambio de día o pago de día) debe indicar obligatoriamente el motivo y enviar correo.'], 422);
        }
    } elseif ($codigo === 'DL' && $esLibreProgramado) {
        $correoEnviado = 1;
        if (empty($comentario)) {
            $comentario = 'Día Libre programado según rotación';
        }
    }

    // Validar comentarios para J y E
    if (($codigo === 'J' || $codigo === 'E') && empty($comentario)) {
        jsonResponse(['status' => 'error', 'message' => 'Es obligatorio ingresar un comentario del porqué de la falta (J / E).'], 422);
    }

    // Si es AP, CAL, R o T, correo_enviado siempre es 1
    if (in_array($codigo, ['AP', 'CAL', 'R', 'T'])) {
        $correoEnviado = 1;
    }

    // Upsert
    $userId = $_SESSION['user_id'] ?? null;
    $stmt = $pdo->prepare("
        INSERT INTO asistencias (analista_id, fecha, codigo, correo_enviado, comentario, updated_by, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
        ON CONFLICT(analista_id, fecha) DO UPDATE SET
            codigo = excluded.codigo,
            correo_enviado = excluded.correo_enviado,
            comentario = excluded.comentario,
            updated_by = excluded.updated_by,
            updated_at = CURRENT_TIMESTAMP
    ");
    $stmt->execute([$analistaId, $fecha, $codigo, $correoEnviado, $comentario, $userId]);

    // Registrar en auditoría
    registrarAuditoria($pdo, $analistaId, $fecha, $codAnt, $codigo, $comAnt, $comentario, $origen);

    jsonResponse([
        'status' => 'success',
        'message' => 'Asistencia guardada con éxito.',
        'data' => [
            'analista_id' => $analistaId,
            'fecha' => $fecha,
            'codigo' => $codigo,
            'correo_enviado' => $correoEnviado,
            'comentario' => $comentario,
            'alerta_correo' => ($codigo === 'J' && $correoEnviado === 0)
        ]
    ]);
}

// Marcado de Reposos y Licencias por Rango de Fechas
if ($action === 'guardar_rango_licencia') {
    $analistaId = intval($_POST['analista_id'] ?? 0);
    $fechaInicio = trim($_POST['fecha_inicio'] ?? '');
    $fechaFin = trim($_POST['fecha_fin'] ?? '');
    $codigo = strtoupper(trim($_POST['codigo'] ?? 'J'));
    $tipoLicencia = trim($_POST['tipo_licencia'] ?? 'Reposo Médico');
    $numCertificado = trim($_POST['num_certificado'] ?? '');
    $comentario = trim($_POST['comentario'] ?? '');
    $correoEnviado = isset($_POST['correo_enviado']) ? intval($_POST['correo_enviado']) : 1;

    if (!$analistaId || !$fechaInicio || !$fechaFin) {
        jsonResponse(['status' => 'error', 'message' => 'Analista y rango de fechas son obligatorios.'], 400);
    }

    $dtInicio = new DateTime($fechaInicio);
    $dtFin = new DateTime($fechaFin);
    if ($dtInicio > $dtFin) {
        jsonResponse(['status' => 'error', 'message' => 'La fecha de inicio no puede ser posterior a la fecha de fin.'], 422);
    }

    $diffDays = $dtInicio->diff($dtFin)->days + 1;
    if ($diffDays > 60) {
        jsonResponse(['status' => 'error', 'message' => 'El rango máximo permitido es de 60 días.'], 422);
    }

    // Armar comentario descriptivo
    $partesCom = ["[{$tipoLicencia}]"];
    if (!empty($numCertificado)) {
        $partesCom[] = "Certificado N°: {$numCertificado}";
    }
    if (!empty($comentario)) {
        $partesCom[] = $comentario;
    }
    $comentarioCompleto = implode(' - ', $partesCom);

    // Sentencias
    $userId = $_SESSION['user_id'] ?? null;
    $stmtPrev = $pdo->prepare("SELECT codigo, comentario FROM asistencias WHERE analista_id = ? AND fecha = ?");
    $stmtUpsert = $pdo->prepare("
        INSERT INTO asistencias (analista_id, fecha, codigo, correo_enviado, comentario, updated_by, updated_at)
        VALUES (?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
        ON CONFLICT(analista_id, fecha) DO UPDATE SET
            codigo = excluded.codigo,
            correo_enviado = excluded.correo_enviado,
            comentario = excluded.comentario,
            updated_by = excluded.updated_by,
            updated_at = CURRENT_TIMESTAMP
    ");

    $periodo = new DatePeriod($dtInicio, new DateInterval('P1D'), (clone $dtFin)->modify('+1 day'));
    $diasAplicados = 0;

    foreach ($periodo as $dt) {
        $fechaActual = $dt->format('Y-m-d');
        
        $stmtPrev->execute([$analistaId, $fechaActual]);
        $prev = $stmtPrev->fetch();
        $codAnt = $prev['codigo'] ?? null;
        $comAnt = $prev['comentario'] ?? null;

        $stmtUpsert->execute([$analistaId, $fechaActual, $codigo, $correoEnviado, $comentarioCompleto, $userId]);

        registrarAuditoria($pdo, $analistaId, $fechaActual, $codAnt, $codigo, $comAnt, $comentarioCompleto, 'rango_licencia', "Rango del {$fechaInicio} al {$fechaFin} ({$diffDays} días)");
        $diasAplicados++;
    }

    jsonResponse([
        'status' => 'success',
        'message' => "Licencia/Reposo registrado exitosamente en {$diasAplicados} días (del {$fechaInicio} al {$fechaFin}).",
        'dias_aplicados' => $diasAplicados
    ]);
}

// Consultar Historial de Auditoría (Audit Log)
if ($action === 'get_auditoria') {
    $analistaId = isset($_GET['analista_id']) && $_GET['analista_id'] !== '' ? intval($_GET['analista_id']) : null;
    $fecha = isset($_GET['fecha']) && $_GET['fecha'] !== '' ? trim($_GET['fecha']) : null;
    $mes = isset($_GET['mes']) && $_GET['mes'] !== '' ? intval($_GET['mes']) : null;
    $anio = isset($_GET['anio']) && $_GET['anio'] !== '' ? intval($_GET['anio']) : null;
    $limit = isset($_GET['limit']) ? min(200, intval($_GET['limit'])) : 60;

    $where = ["1=1"];
    $params = [];

    if ($analistaId !== null) {
        $where[] = "au.analista_id = ?";
        $params[] = $analistaId;
    }
    if ($fecha !== null) {
        $where[] = "au.fecha_asistencia = ?";
        $params[] = $fecha;
    }
    if ($mes !== null && $anio !== null) {
        $diasEnMes = cal_days_in_month(CAL_GREGORIAN, $mes, $anio);
        $fechaIniMes = sprintf("%04d-%02d-01", $anio, $mes);
        $fechaFinMes = sprintf("%04d-%02d-%02d", $anio, $mes, $diasEnMes);
        $where[] = "au.fecha_asistencia BETWEEN ? AND ?";
        $params[] = $fechaIniMes;
        $params[] = $fechaFinMes;
    }

    $sql = "
        SELECT au.*, 
               a.cedula, a.nombres, a.apellidos,
               s.nombre AS supervisor_nombre
        FROM auditoria_asistencias au
        JOIN analistas a ON au.analista_id = a.id
        LEFT JOIN supervisores s ON a.supervisor_id = s.id
        WHERE " . implode(" AND ", $where) . "
        ORDER BY au.created_at DESC, au.id DESC
        LIMIT $limit
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $auditorias = $stmt->fetchAll();

    foreach ($auditorias as &$au) {
        $au['analista_nombre'] = trim(($au['nombres'] ?? '') . ' ' . ($au['apellidos'] ?? ''));
        $au['fecha_hora_formateada'] = date('d/m/Y h:i A', strtotime($au['created_at']));
        $au['fecha_asistencia_formateada'] = date('d/m/Y', strtotime($au['fecha_asistencia']));
    }

    jsonResponse([
        'status' => 'success',
        'data' => $auditorias,
        'total' => count($auditorias)
    ]);
}

if ($action === 'confirmar_correo') {
    $analistaId = intval($_POST['analista_id'] ?? 0);
    $fecha = trim($_POST['fecha'] ?? '');
    $correoEnviado = intval($_POST['correo_enviado'] ?? 1);

    if (!$analistaId || !$fecha) {
        jsonResponse(['status' => 'error', 'message' => 'Parámetros no válidos.'], 400);
    }

    $stmtPrev = $pdo->prepare("SELECT codigo, comentario FROM asistencias WHERE analista_id = ? AND fecha = ?");
    $stmtPrev->execute([$analistaId, $fecha]);
    $prev = $stmtPrev->fetch();

    $userId = $_SESSION['user_id'] ?? null;
    $stmt = $pdo->prepare("
        UPDATE asistencias 
        SET correo_enviado = ?, updated_by = ?, updated_at = CURRENT_TIMESTAMP
        WHERE analista_id = ? AND fecha = ?
    ");
    $stmt->execute([$correoEnviado, $userId, $analistaId, $fecha]);

    if ($prev) {
        $rol = $_SESSION['current_role'] ?? 'supervisor';
        $nombre = !empty($_SESSION['usuario_nombre'])
            ? $_SESSION['usuario_nombre'] . (!empty($_SESSION['usuario_username']) ? " (@{$_SESSION['usuario_username']})" : '')
            : 'Supervisor Operativo';
        try {
            $stmtAudit = $pdo->prepare("
                INSERT INTO auditoria_asistencias (analista_id, fecha_asistencia, codigo_anterior, codigo_nuevo, comentario_anterior, comentario_nuevo, usuario_rol, usuario_nombre, origen, detalles, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'confirmar_correo', ?, CURRENT_TIMESTAMP)
            ");
            $stmtAudit->execute([
                $analistaId, $fecha, $prev['codigo'], $prev['codigo'],
                $prev['comentario'], $prev['comentario'],
                $rol, $nombre,
                $correoEnviado ? 'Confirmó envío de correo pendiente' : 'Marcó correo como pendiente'
            ]);
        } catch (Exception $e) {}
    }

    jsonResponse([
        'status' => 'success',
        'message' => 'Estado del correo actualizado exitosamente.'
    ]);
}

jsonResponse(['status' => 'error', 'message' => 'Acción no reconocida.'], 404);
