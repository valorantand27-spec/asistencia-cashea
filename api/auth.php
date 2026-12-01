<?php
/**
 * api/auth.php - Autenticación, Cambio de Contraseña y Gestión de Usuarios
 */
require_once __DIR__ . '/../config.php';

$pdo = getDBConnection();
sincronizarUsuariosPorDefecto($pdo);

$action = $_REQUEST['action'] ?? '';

if ($action === 'login') {
    $username = strtolower(trim($_POST['username'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (!$username || $password === '') {
        jsonResponse(['status' => 'error', 'message' => 'Debe ingresar su usuario y contraseña.'], 400);
    }

    $stmt = $pdo->prepare("SELECT * FROM usuarios WHERE LOWER(username) = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        jsonResponse(['status' => 'error', 'message' => 'Usuario o contraseña incorrectos.'], 401);
    }

    if (isset($user['activo']) && intval($user['activo']) === 0) {
        jsonResponse(['status' => 'error', 'message' => 'Este usuario se encuentra desactivado. Contacte al Administrador.'], 403);
    }

    // Guardar sesión autenticada
    $_SESSION['user_id'] = intval($user['id']);
    $_SESSION['usuario_username'] = $user['username'];
    $_SESSION['usuario_nombre'] = $user['nombre'];
    $_SESSION['current_role'] = $user['rol'];
    $_SESSION['supervisor_id'] = $user['supervisor_id'] ? intval($user['supervisor_id']) : null;

    jsonResponse([
        'status' => 'success',
        'message' => 'Bienvenido, ' . $user['nombre'],
        'redirect' => 'index.php',
        'user' => [
            'id' => intval($user['id']),
            'username' => $user['username'],
            'nombre' => $user['nombre'],
            'rol' => $user['rol']
        ]
    ]);
}

if ($action === 'logout') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();

    if ($_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['json'])) {
        header('Location: ../login.php');
        exit;
    }

    jsonResponse(['status' => 'success', 'message' => 'Sesión cerrada correctamente.', 'redirect' => 'login.php']);
}

if ($action === 'change_password') {
    requireAuth(true);

    $userId = intval($_SESSION['user_id'] ?? 0);
    $actual = $_POST['password_actual'] ?? '';
    $nueva = $_POST['password_nueva'] ?? '';
    $confirmar = $_POST['password_confirmar'] ?? '';

    if ($actual === '' || $nueva === '' || $confirmar === '') {
        jsonResponse(['status' => 'error', 'message' => 'Todos los campos son obligatorios.'], 400);
    }
    if (strlen($nueva) < 4) {
        jsonResponse(['status' => 'error', 'message' => 'La nueva contraseña debe tener al menos 4 caracteres.'], 422);
    }
    if ($nueva !== $confirmar) {
        jsonResponse(['status' => 'error', 'message' => 'La nueva contraseña y su confirmación no coinciden.'], 422);
    }

    $stmt = $pdo->prepare("SELECT password FROM usuarios WHERE id = ?");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($actual, $row['password'])) {
        jsonResponse(['status' => 'error', 'message' => 'La contraseña actual es incorrecta.'], 401);
    }

    $nuevoHash = password_hash($nueva, PASSWORD_DEFAULT);
    $upd = $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
    $upd->execute([$nuevoHash, $userId]);

    jsonResponse(['status' => 'success', 'message' => 'Tu contraseña ha sido actualizada exitosamente.']);
}

if ($action === 'list_users') {
    requireAdminOrCoordinador(true);

    $sql = "
        SELECT u.id, u.username, u.nombre, u.rol, u.supervisor_id, 
               COALESCE(u.activo, 1) AS activo, u.created_at,
               s.nombre AS supervisor_nombre
        FROM usuarios u
        LEFT JOIN supervisores s ON u.supervisor_id = s.id
        ORDER BY 
            CASE u.rol WHEN 'admin' THEN 1 WHEN 'coordinador' THEN 2 ELSE 3 END,
            u.nombre ASC
    ";
    $users = $pdo->query($sql)->fetchAll();
    jsonResponse(['status' => 'success', 'data' => $users]);
}

if ($action === 'create_user') {
    requireAdminOrCoordinador(true);

    $username = strtolower(trim($_POST['username'] ?? ''));
    $nombre = trim($_POST['nombre'] ?? '');
    $rol = trim($_POST['rol'] ?? 'supervisor');
    $password = $_POST['password'] ?? '1234';
    $supervisorId = !empty($_POST['supervisor_id']) ? intval($_POST['supervisor_id']) : null;

    if (!$username || !$nombre) {
        jsonResponse(['status' => 'error', 'message' => 'Usuario y nombre completo son obligatorios.'], 400);
    }
    if (!preg_match('/^[a-z0-9._-]+$/', $username)) {
        jsonResponse(['status' => 'error', 'message' => 'El usuario solo puede contener letras minúsculas, números, puntos, guiones y guion bajo.'], 422);
    }
    if (!in_array($rol, ['admin', 'coordinador', 'supervisor'], true)) {
        jsonResponse(['status' => 'error', 'message' => 'Rol no válido.'], 422);
    }
    if ($rol === 'admin' && !esAdmin()) {
        jsonResponse(['status' => 'error', 'message' => 'Solo el Administrador puede crear otros usuarios con rol Admin.'], 403);
    }
    if (strlen($password) < 4) {
        jsonResponse(['status' => 'error', 'message' => 'La contraseña debe tener al menos 4 caracteres.'], 422);
    }

    $stmtCheck = $pdo->prepare("SELECT id FROM usuarios WHERE LOWER(username) = ?");
    $stmtCheck->execute([$username]);
    if ($stmtCheck->fetch()) {
        jsonResponse(['status' => 'error', 'message' => "El usuario '{$username}' ya existe."], 409);
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("
        INSERT INTO usuarios (username, nombre, rol, supervisor_id, password, activo)
        VALUES (?, ?, ?, ?, ?, 1)
    ");
    $stmt->execute([$username, $nombre, $rol, $supervisorId, $hash]);

    jsonResponse(['status' => 'success', 'message' => "Usuario '{$username}' creado correctamente."]);
}

if ($action === 'reset_password') {
    requireAdminOrCoordinador(true);

    $targetId = intval($_POST['id'] ?? 0);
    $nueva = $_POST['password'] ?? '1234';

    if (!$targetId || strlen($nueva) < 4) {
        jsonResponse(['status' => 'error', 'message' => 'ID inválido o contraseña menor a 4 caracteres.'], 400);
    }

    $stmtTarget = $pdo->prepare("SELECT id, username, rol FROM usuarios WHERE id = ?");
    $stmtTarget->execute([$targetId]);
    $target = $stmtTarget->fetch();

    if (!$target) {
        jsonResponse(['status' => 'error', 'message' => 'Usuario no encontrado.'], 404);
    }
    if ($target['rol'] === 'admin' && !esAdmin()) {
        jsonResponse(['status' => 'error', 'message' => 'Solo un usuario Admin puede restablecer la clave de otro Admin.'], 403);
    }

    $hash = password_hash($nueva, PASSWORD_DEFAULT);
    $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?")->execute([$hash, $targetId]);

    jsonResponse(['status' => 'success', 'message' => "Contraseña de @{$target['username']} actualizada correctamente."]);
}

if ($action === 'toggle_active') {
    requireAdminOrCoordinador(true);

    $targetId = intval($_POST['id'] ?? 0);
    $myId = intval($_SESSION['user_id'] ?? 0);

    if (!$targetId) {
        jsonResponse(['status' => 'error', 'message' => 'ID requerido.'], 400);
    }
    if ($targetId === $myId) {
        jsonResponse(['status' => 'error', 'message' => 'No puedes desactivar tu propio usuario en sesión.'], 422);
    }

    $stmtTarget = $pdo->prepare("SELECT id, username, rol, COALESCE(activo, 1) AS activo FROM usuarios WHERE id = ?");
    $stmtTarget->execute([$targetId]);
    $target = $stmtTarget->fetch();

    if (!$target) {
        jsonResponse(['status' => 'error', 'message' => 'Usuario no encontrado.'], 404);
    }
    if ($target['username'] === 'admin') {
        jsonResponse(['status' => 'error', 'message' => 'No se puede desactivar la cuenta principal de administrador.'], 422);
    }
    if ($target['rol'] === 'admin' && !esAdmin()) {
        jsonResponse(['status' => 'error', 'message' => 'Solo Admin puede modificar cuentas Admin.'], 403);
    }

    $nuevoEstado = ($target['activo'] == 1) ? 0 : 1;
    $pdo->prepare("UPDATE usuarios SET activo = ? WHERE id = ?")->execute([$nuevoEstado, $targetId]);

    jsonResponse([
        'status' => 'success',
        'message' => $nuevoEstado ? "Usuario @{$target['username']} activado." : "Usuario @{$target['username']} desactivado."
    ]);
}

jsonResponse(['status' => 'error', 'message' => 'Acción de autenticación no válida.'], 404);
