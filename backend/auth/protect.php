<?php

require_once __DIR__ . '/session.php';

iniciarSesion();

if (!isset($_SESSION['usuario_id'])) {

    avisarSesionCaducada();

    responderJson(401, [
        "message" => sesionCaducada()
            ? "Tu sesión ha caducado. Inicia sesión de nuevo."
            : "No autorizado"
    ]);

    exit;
}

// Con una contraseña temporal pendiente de cambiar, solo se permite cambiarla
// (change_password.php), consultar la sesión (check_auth.php) o cerrarla (logout.php)
if (!empty($_SESSION['debe_cambiar_password'])) {

    responderJson(403, [
        "success" => false,
        "message" => "Debes cambiar tu contraseña antes de continuar",
        "cambio_password_obligatorio" => true
    ]);

    exit;
}

// Protección CSRF en peticiones que modifican datos
exigirPeticionAjax();

// Liberar el bloqueo de sesión (los datos de $_SESSION siguen siendo legibles)
session_write_close();
