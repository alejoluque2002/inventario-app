<?php

/**
 * Límite de peticiones para la recuperación de contraseña.
 * Cuenta cada petición (no solo los fallos): evita que se use para enviar
 * correos en masa o para probar enlaces. Ficheros temporales, como en login.
 */

function rutaLimiteRecuperacion($ambito, $clave)
{
    return sys_get_temp_dir() . DIRECTORY_SEPARATOR
        . 'inventario_rec_' . hash('sha256', $ambito . '|' . $clave) . '.json';
}

/**
 * Registra una petición y devuelve true si todavía está dentro del límite.
 * La ventana empieza en la primera petición y se reinicia al expirar.
 */
function recuperacionPermitida($ambito, $clave, $maximo, $ventanaSegundos)
{
    $ruta = rutaLimiteRecuperacion($ambito, $clave);
    $ahora = time();
    $datos = ['n' => 0, 't' => $ahora];

    if (is_file($ruta)) {
        $leido = json_decode((string) @file_get_contents($ruta), true);

        if (is_array($leido) && isset($leido['n'], $leido['t'])
            && $ahora - (int) $leido['t'] <= $ventanaSegundos) {
            $datos = ['n' => (int) $leido['n'], 't' => (int) $leido['t']];
        }
    }

    $datos['n']++;

    @file_put_contents($ruta, json_encode($datos), LOCK_EX);

    return $datos['n'] <= $maximo;
}
