<?php

require_once __DIR__ . '/session.php';
require_once __DIR__ . '/rate_limit_recuperacion.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/mailer.php';

header("Content-Type: application/json");

const RECUPERACION_MINUTOS_VALIDEZ = 30;

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    responderJson(405, ['success' => false, 'message' => 'Método no permitido']);
    exit;
}

exigirPeticionAjax();

$data = json_decode(file_get_contents("php://input"), true);

$email = (is_array($data) && isset($data['email']) && is_string($data['email']))
    ? trim($data['email'])
    : '';

if ($email === '' || strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    responderJson(400, ['success' => false, 'message' => 'Introduce un email válido']);
    exit;
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '';

// Por IP: 10 solicitudes por hora (también frena que se use para averiguar qué emails existen)
if (!recuperacionPermitida('olvido_ip', $ip, 10, 3600)) {
    header('Retry-After: 3600');
    responderJson(429, [
        'success' => false,
        'message' => 'Demasiadas solicitudes. Inténtalo de nuevo más tarde.'
    ]);
    exit;
}

// Por email: 3 solicitudes por hora
if (!recuperacionPermitida('olvido_email', strtolower($email), 3, 3600)) {
    header('Retry-After: 3600');
    responderJson(429, [
        'success' => false,
        'message' => 'Ya has solicitado varios enlaces para este email. Revisa tu bandeja de entrada (y el spam) o inténtalo de nuevo en una hora.'
    ]);
    exit;
}

$appUrl = rtrim((string) env('APP_URL', ''), '/');

if ($appUrl === '') {
    error_log('Recuperación de contraseña: falta APP_URL en .env');
    responderJson(500, [
        'success' => false,
        'message' => 'La recuperación de contraseña no está configurada. Contacta con el administrador.'
    ]);
    exit;
}

try {

    $database = new Database();
    $db = $database->connect();

    $stmt = $db->prepare("SELECT id, nombre, email FROM usuarios WHERE email = :email");
    $stmt->execute([':email' => $email]);
    $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$usuario) {
        responderJson(404, [
            'success' => false,
            'message' => 'No existe ninguna cuenta con ese email. Revisa que esté bien escrito o consulta con el administrador.'
        ]);
        exit;
    }

    $ahora = time();

    // Un solo enlace vigente por usuario (+ limpieza de enlaces caducados hace más de un día)
    $stmt = $db->prepare("
        DELETE FROM password_resets
        WHERE usuario_id = :usuario_id OR expira_en < :limpieza
    ");
    $stmt->execute([
        ':usuario_id' => $usuario['id'],
        ':limpieza'   => date('Y-m-d H:i:s', $ahora - 86400)
    ]);

    // El token solo viaja en el email; en la base de datos queda su hash
    $token = bin2hex(random_bytes(32));

    $stmt = $db->prepare("
        INSERT INTO password_resets (usuario_id, token_hash, expira_en)
        VALUES (:usuario_id, :token_hash, :expira_en)
    ");
    $stmt->execute([
        ':usuario_id' => $usuario['id'],
        ':token_hash' => hash('sha256', $token),
        ':expira_en'  => date('Y-m-d H:i:s', $ahora + RECUPERACION_MINUTOS_VALIDEZ * 60)
    ]);

    // El token va en el fragmento (#): no llega al servidor, ni a logs, ni al Referer
    $enlace = $appUrl . '/frontend/restablecer-password.html#token=' . $token;

    $nombre = htmlspecialchars($usuario['nombre'], ENT_QUOTES, 'UTF-8');
    $enlaceHtml = htmlspecialchars($enlace, ENT_QUOTES, 'UTF-8');

    $cuerpo = "
    <html>
    <body style='font-family: Arial, sans-serif; color: #333;'>
        <h2>Restablecer tu contraseña</h2>
        <p>Hola, {$nombre}:</p>
        <p>Hemos recibido una solicitud para restablecer la contraseña de tu cuenta en el Gestor de Inventario.</p>
        <p><a href='{$enlaceHtml}'>Elegir una contraseña nueva</a></p>
        <p>El enlace caduca en " . RECUPERACION_MINUTOS_VALIDEZ . " minutos y solo se puede usar una vez.</p>
        <p>Si no lo has solicitado tú, ignora este mensaje: tu contraseña no cambiará.</p>
    </body>
    </html>
    ";

    $enviado = enviarEmail($usuario['email'], 'Restablecer tu contraseña - Gestor de Inventario', $cuerpo);

    if (!$enviado) {
        // Sin correo no sirve de nada el enlace guardado
        $db->prepare("DELETE FROM password_resets WHERE usuario_id = :id")
           ->execute([':id' => $usuario['id']]);

        responderJson(500, [
            'success' => false,
            'message' => 'No se pudo enviar el correo. Inténtalo más tarde o contacta con el administrador.'
        ]);
        exit;
    }

    responderJson(200, [
        'success' => true,
        'message' => 'Te hemos enviado un enlace para restablecer la contraseña. Caduca en '
            . RECUPERACION_MINUTOS_VALIDEZ . ' minutos.'
    ]);

} catch (Throwable $e) {
    error_log('Error en la recuperación de contraseña: ' . $e->getMessage());
    responderJson(500, ['success' => false, 'message' => 'No se pudo procesar la solicitud. Inténtalo más tarde.']);
}
