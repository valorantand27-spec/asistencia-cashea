<?php
/**
 * api/supervisores.php - Gestión de supervisores y métricas del tablero
 */
require_once __DIR__ . '/../config.php';
requireAuth(true);

$pdo = getDBConnection();
actualizarEstadosAutomaticos($pdo);

$action = $_REQUEST['action'] ?? 'list';

if ($action === 'list') {
    // Consulta para el tablero de la Imagen 1:
    // Supervisor | Cant. ejecutivo (analistas activos != 'Egreso')
    $sql = "
        SELECT 
            s.id,
            s.nombre,
            s.correo,
            s.telefono,
            s.activo,
            COUNT(CASE WHEN a.estado != 'Egreso' THEN 1 END) AS cant_ejecutivo,
            COUNT(CASE WHEN a.estado = 'Nuevo Ingreso' THEN 1 END) AS cant_nuevo_ingreso,
            COUNT(CASE WHEN a.estado = 'Regular' THEN 1 END) AS cant_regular,
            COUNT(CASE WHEN a.estado = 'Egreso' THEN 1 END) AS cant_egreso
        FROM supervisores s
        LEFT JOIN analistas a ON a.supervisor_id = s.id
        WHERE s.activo = 1
        GROUP BY s.id, s.nombre, s.correo, s.telefono, s.activo
        ORDER BY cant_ejecutivo DESC, s.nombre ASC
    ";
    $stmt = $pdo->query($sql);
    $supervisores = $stmt->fetchAll();

    $totalAnalistas = 0;
    $totalNuevos = 0;
    $totalRegulares = 0;
    $totalEgresos = 0;

    foreach ($supervisores as $sup) {
        $totalAnalistas += intval($sup['cant_ejecutivo']);
        $totalNuevos += intval($sup['cant_nuevo_ingreso']);
        $totalRegulares += intval($sup['cant_regular']);
        $totalEgresos += intval($sup['cant_egreso']);
    }

    // Analistas sin supervisor asignado
    $stmtSin = $pdo->query("SELECT COUNT(*) AS total FROM analistas WHERE supervisor_id IS NULL AND estado != 'Egreso'");
    $sinSupervisor = intval($stmtSin->fetch()['total']);
    $totalAnalistas += $sinSupervisor;

    jsonResponse([
        'status' => 'success',
        'data' => $supervisores,
        'sin_supervisor' => $sinSupervisor,
        'totales' => [
            'total_analistas_activos' => $totalAnalistas,
            'total_nuevos' => $totalNuevos,
            'total_regulares' => $totalRegulares,
            'total_egresos' => $totalEgresos,
            'total_supervisores' => count($supervisores)
        ]
    ]);
}

if ($action === 'create') {
    requireAdminOrCoordinador(true);
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');

    if (!$nombre) {
        jsonResponse(['status' => 'error', 'message' => 'El nombre del supervisor es requerido.'], 400);
    }

    $stmt = $pdo->prepare("INSERT INTO supervisores (nombre, correo, telefono, activo) VALUES (?, ?, ?, 1)");
    $stmt->execute([$nombre, $correo, $telefono]);
    $newSupId = $pdo->lastInsertId();

    $usernameCreado = crearUsuarioParaSupervisor($pdo, $newSupId, $nombre, '1234');

    jsonResponse([
        'status' => 'success',
        'message' => "Supervisor registrado exitosamente (Usuario de acceso: {$usernameCreado}, clave: 1234).",
        'id' => $newSupId,
        'username' => $usernameCreado
    ]);
}

if ($action === 'update') {
    requireAdminOrCoordinador(true);
    $id = intval($_POST['id'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? '');
    $correo = trim($_POST['correo'] ?? '');
    $telefono = trim($_POST['telefono'] ?? '');

    if (!$id || !$nombre) {
        jsonResponse(['status' => 'error', 'message' => 'ID y nombre son obligatorios.'], 400);
    }

    $stmt = $pdo->prepare("UPDATE supervisores SET nombre = ?, correo = ?, telefono = ? WHERE id = ?");
    $stmt->execute([$nombre, $correo, $telefono, $id]);
    $pdo->prepare("UPDATE usuarios SET nombre = ? WHERE supervisor_id = ?")->execute([$nombre, $id]);

    jsonResponse(['status' => 'success', 'message' => 'Supervisor actualizado exitosamente.']);
}

if ($action === 'delete') {
    requireAdminOrCoordinador(true);
    $id = intval($_POST['id'] ?? 0);
    $nuevoSupervisorId = !empty($_POST['nuevo_supervisor_id']) ? intval($_POST['nuevo_supervisor_id']) : null;

    if (!$id) {
        jsonResponse(['status' => 'error', 'message' => 'ID de supervisor no válido.'], 400);
    }

    // Contar cuántos analistas tiene asignados
    $stmtCount = $pdo->prepare("SELECT COUNT(*) as total FROM analistas WHERE supervisor_id = ? AND estado != 'Egreso'");
    $stmtCount->execute([$id]);
    $analistasAsignados = intval($stmtCount->fetch()['total']);

    if ($analistasAsignados > 0) {
        if (!$nuevoSupervisorId || $nuevoSupervisorId === $id) {
            jsonResponse([
                'status' => 'requiere_reasignacion',
                'analistas_asignados' => $analistasAsignados,
                'message' => "El supervisor tiene {$analistasAsignados} analistas activos asignados. Debe seleccionar a quién reasignar su plantilla antes de eliminarlo."
            ], 422);
        }

        // Reasignar la plantilla de analistas al nuevo supervisor
        $stmtReasig = $pdo->prepare("UPDATE analistas SET supervisor_id = ? WHERE supervisor_id = ?");
        $stmtReasig->execute([$nuevoSupervisorId, $id]);
    }

    // Desactivar el supervisor y su usuario de acceso (baja lógica para mantener integridad de historial)
    $stmtDel = $pdo->prepare("UPDATE supervisores SET activo = 0 WHERE id = ?");
    $stmtDel->execute([$id]);
    $pdo->prepare("UPDATE usuarios SET activo = 0 WHERE supervisor_id = ?")->execute([$id]);

    jsonResponse([
        'status' => 'success',
        'message' => $analistasAsignados > 0 
            ? "Supervisor eliminado exitosamente y sus {$analistasAsignados} analistas fueron reasignados correctamente."
            : "Supervisor eliminado exitosamente."
    ]);
}

jsonResponse(['status' => 'error', 'message' => 'Acción no permitida.'], 404);
