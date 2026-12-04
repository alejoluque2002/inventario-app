<?php

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/rate_limit_recuperacion.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/log.php';
require_once __DIR__ . '/../services/mailer.php';

header("Content-Type: application/json");

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responderJson(405, ['success' => false, 'message' => 'Método no permitido']);
    exit;
}

exigirPeticionAjax();

// Por IP: 10 intentos cada 15 minutos
if (!recuperacionPermitida('reset_ip', $_SERVER['REMOTE_ADDR'] ?? '', 10, 900)) {
    header('Retry-After: 900');
    responderJson(429, [
        'success' => false,
        'message' => 'Demasiados intentos. Inténtalo de nuevo en unos minutos.'
    ]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (
    !is_array($data) ||
    !isset($data['token']) || !is_string($data['token']) ||
    !isset($data['password_nuevo']) || !is_string($data['password_nuevo'])
) {
    responderJson(400, ['success' => false, 'message' => 'Faltan datos']);
    exit;
}

// bcrypt solo usa los primeros 72 bytes
if (strlen($data['password_nuevo']) < 8 || strlen($data['password_nuevo']) > 72) {
    responderJson(400, [
        'success' => false,
        'message' => 'La nueva contraseña debe tener entre 8 y 72 caracteres'
    ]);
    exit;
}

$mensajeEnlace = 'El enlace no es válido o ha caducado. Solicita uno nuevo.';

if (!preg_match('/^[a-f0-9]{64}$/', $data['token'])) {
    responderJson(400, ['success' => false, 'message' => $mensajeEnlace]);
    exit;
}

$database = new Database();
$db = $database->connect();

$stmt = $db->prepare("
    SELECT r.id AS reset_id, u.id AS usuario_id, u.nombre, u.email
    FROM password_resets r
    JOIN usuarios u ON u.id = r.usuario_id
    WHERE r.token_hash = :token_hash AND r.expira_en > :ahora
");
$stmt->execute([
    ':token_hash' => hash('sha256', $data['token']),
    ':ahora'      => date('Y-m-d H:i:s')
]);
$reset = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$reset) {
    responderJson(400, ['success' => false, 'message' => $mensajeEnlace]);
    exit;
}

$hash = password_hash($data['password_nuevo'], PASSWORD_DEFAULT);

try {

    $db->beginTransaction();

    // Se consume el enlace primero: si dos peticiones llegan a la vez, solo una lo borra
    $stmt = $db->prepare("DELETE FROM password_resets WHERE id = :id");
    $stmt->execute([':id' => $reset['reset_id']]);

    if ($stmt->rowCount() !== 1) {
        $db->rollBack();
        responderJson(400, ['success' => false, 'message' => $mensajeEnlace]);
        exit;
    }

    $stmt = $db->prepare("
        UPDATE usuarios SET password = :password, debe_cambiar_password = 0 WHERE id = :id
    ");
    $stmt->execute([':password' => $hash, ':id' => $reset['usuario_id']]);

    // Cualquier otro enlace pendiente de este usuario deja de valer
    $stmt = $db->prepare("DELETE FROM password_resets WHERE usuario_id = :id");
    $stmt->execute([':id' => $reset['usuario_id']]);

    $db->commit();

} catch (Throwable $e) {

    if ($db->inTransaction()) {
        $db->rollBack();
    }

    error_log('Error al restablecer la contraseña: ' . $e->getMessage());
    responderJson(500, ['success' => false, 'message' => 'No se pudo cambiar la contraseña']);
    exit;
}

responderJson(200, ['success' => true], true);

// Tareas posteriores a la respuesta: que un fallo aquí no afecte al resultado

try {
    $log = new Log($db);
    $log->registrar(
        $reset['usuario_id'],
        $reset['nombre'],
        'EDITAR',
        'Contraseña restablecida por email: ' . $reset['nombre']
    );
} catch (Throwable $e) {
    error_log('No se pudo registrar la actividad: ' . $e->getMessage());
}

$nombre = htmlspecialchars($reset['nombre'], ENT_QUOTES, 'UTF-8');

enviarEmail(
    $reset['email'],
    'Tu contraseña se ha cambiado - Gestor de Inventario',
    "<html><body style='font-family: Arial, sans-serif; color: #333;'>
        <p>Hola, {$nombre}:</p>
        <p>La contraseña de tu cuenta en el Gestor de Inventario se acaba de cambiar.</p>
        <p>Si no has sido tú, avisa cuanto antes al administrador.</p>
    </body></html>"
);
