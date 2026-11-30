<?php

require_once __DIR__ . '/../config/bootstrap.php';

/**
 * Inicia la sesión con cookies seguras (HttpOnly, SameSite y Secure bajo HTTPS).
 */
function iniciarSesion()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['SERVER_PORT'] ?? '') == 443);

    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');

    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);

    // El servidor no debe borrar la sesión antes de que la caduque esta app
    ini_set('session.gc_maxlifetime', (string) (max(1, (int) env('SESION_DURACION_MAXIMA_HORAS', 12)) * 3600));

    session_start();

    comprobarCaducidadSesion();
}

/**
 * Caducidad de sesión: por inactividad y por duración máxima.
 * Si la sesión ha caducado se vacía y se cambia su identificador.
 */
function comprobarCaducidadSesion()
{
    if (!isset($_SESSION['usuario_id'])) {
        return;
    }

    $ahora      = time();
    $inactividad = max(1, (int) env('SESION_INACTIVIDAD_MINUTOS', 30)) * 60;
    $maxima      = max(1, (int) env('SESION_DURACION_MAXIMA_HORAS', 12)) * 3600;
    $ultima      = $_SESSION['ultima_actividad'] ?? $ahora;
    $inicio      = $_SESSION['inicio_sesion'] ?? $ahora;

    if (($ahora - $ultima) > $inactividad || ($ahora - $inicio) > $maxima) {
        $_SESSION = [];
        session_regenerate_id(true);
        sesionCaducada(true);
        return;
    }

    $_SESSION['ultima_actividad'] = $ahora;
    $_SESSION['inicio_sesion']    = $inicio;
}

/**
 * Registra (o consulta) si en esta petición la sesión acaba de caducar.
 */
function sesionCaducada($establecer = null)
{
    static $caducada = false;

    if ($establecer !== null) {
        $caducada = (bool) $establecer;
    }

    return $caducada;
}

/**
 * Cabecera que usa el frontend para mostrar "tu sesión ha caducado".
 */
function avisarSesionCaducada()
{
    if (sesionCaducada()) {
        header('X-Sesion-Caducada: 1');
    }
}

/**
 * Defensa CSRF: toda petición que modifica datos debe llevar la cabecera
 * X-Requested-With. Un formulario o una web de terceros no puede añadirla
 * (el navegador exigiría un preflight CORS que este backend no concede).
 */
function exigirPeticionAjax()
{
    $metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if (in_array($metodo, ['GET', 'HEAD', 'OPTIONS'], true)) {
        return;
    }

    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
        responderJson(403, [
            'success' => false,
            'message' => 'Petición no válida'
        ]);
        exit;
    }
}
