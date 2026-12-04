<?php

/**
 * Diagnóstico del envío de correo (solo línea de comandos).
 *
 * Uso (desde la raíz del proyecto):
 *   C:\xampp\php\php.exe scripts\probar-correo.php
 *   C:\xampp\php\php.exe scripts\probar-correo.php otro@ejemplo.com
 *   C:\xampp\php\php.exe scripts\probar-correo.php --sin-verificar
 *
 * Lee MAIL_HOST, MAIL_PORT, MAIL_USER y MAIL_PASS del .env, comprueba la
 * conexión paso a paso y envía un correo de prueba (por defecto a MAIL_USER).
 * No muestra la contraseña ni las órdenes que se envían al servidor, solo sus respuestas.
 *
 * --sin-verificar desactiva la comprobación del certificado SOLO para saber si ese
 * es el problema. No es una solución: nunca se usa en la aplicación.
 */

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit;
}

require_once __DIR__ . '/../backend/config/bootstrap.php';
require_once __DIR__ . '/../backend/libs/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/../backend/libs/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/../backend/libs/PHPMailer/src/Exception.php';

$sinVerificar = in_array('--sin-verificar', $argv, true);
$destino = null;

foreach (array_slice($argv, 1) as $arg) {
    if ($arg !== '--sin-verificar') {
        $destino = $arg;
    }
}

$host    = (string) env('MAIL_HOST', 'smtp.gmail.com');
$puerto  = (int) env('MAIL_PORT', 587);
$usuario = (string) env('MAIL_USER', '');
$clave   = (string) env('MAIL_PASS', '');
$destino = $destino ?: $usuario;

echo "== Configuración ==\n";
echo "Servidor:     $host:$puerto\n";
echo "Usuario:      " . ($usuario !== '' ? $usuario : '(vacío)') . "\n";
echo "Contraseña:   " . ($clave !== '' ? strlen($clave) . ' caracteres' : '(vacía)') . "\n";
echo "Destinatario: " . ($destino !== '' ? $destino : '(ninguno)') . "\n";
echo "PHP:          " . PHP_VERSION . ' | openssl: ' . (extension_loaded('openssl') ? 'sí' : 'NO') . "\n";
echo "openssl.cafile: " . (ini_get('openssl.cafile') ?: '(sin definir)') . "\n";
echo "php.ini:      " . (php_ini_loaded_file() ?: '(ninguno)') . "\n";

if ($usuario === '' || $clave === '' || $destino === '') {
    echo "\nFalta MAIL_USER o MAIL_PASS en el .env.\n";
    exit(1);
}

echo "\n== 1. Conexión al servidor ==\n";
$socket = @stream_socket_client("tcp://$host:$puerto", $errno, $errstr, 10);

if (!$socket) {
    echo "FALLO: no se puede abrir la conexión ($errno) $errstr\n";
    echo "Algo bloquea la salida al puerto $puerto (firewall, antivirus, red) o el servidor/puerto del .env es incorrecto.\n";
    exit(1);
}

echo "OK: se abre la conexión.\n";
echo "Respuesta inicial: " . trim((string) fgets($socket, 512)) . "\n";
fclose($socket);

echo "\n== 2. Diálogo SMTP y envío ==\n";

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->Host       = $host;
    $mail->SMTPAuth   = true;
    $mail->Username   = $usuario;
    $mail->Password   = $clave;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = $puerto;
    $mail->CharSet    = 'UTF-8';
    $mail->Timeout    = 15;

    if ($sinVerificar) {
        echo "(Modo --sin-verificar: certificado sin comprobar, solo para diagnosticar)\n";
        $mail->SMTPOptions = ['ssl' => [
            'verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true
        ]];
    }

    // Se muestran solo las respuestas del servidor; las órdenes del cliente
    // (que incluyen las credenciales codificadas) se descartan.
    $mail->SMTPDebug   = 2;
    $mail->Debugoutput = function ($texto, $nivel) {
        if (stripos($texto, 'CLIENT ->') === 0) {
            return;
        }
        echo '  ' . trim($texto) . "\n";
    };

    $mail->setFrom($usuario, env('MAIL_FROM_NAME', 'Gestor de Inventario'));
    $mail->addAddress($destino);
    $mail->Subject = 'Prueba de correo - Gestor de Inventario';
    $mail->Body    = 'Si lees esto, el envío de correo funciona.';
    $mail->send();

    echo "\nRESULTADO: correo enviado a $destino.\n";
    exit(0);

} catch (Exception $e) {
    echo "\nRESULTADO: FALLO -> " . $mail->ErrorInfo . "\n";
    exit(1);
}
