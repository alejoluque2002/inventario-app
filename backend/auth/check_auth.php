<?php

require_once __DIR__ . '/session.php';

iniciarSesion();

header("Content-Type: application/json");

if (isset($_SESSION['usuario_id'])) {

    $usuario = [
        "id"     => $_SESSION['usuario_id'],
        "nombre" => $_SESSION['usuario_nombre'],
        "rol"    => $_SESSION['usuario_rol'],
        "debe_cambiar_password" => !empty($_SESSION['debe_cambiar_password'])
    ];

    session_write_close();

    echo json_encode([
        "authenticated" => true,
        "usuario" => $usuario
    ]);

} else {

    session_write_close();

    avisarSesionCaducada();
    http_response_code(401);

    echo json_encode([
        "authenticated" => false
    ]);
}
