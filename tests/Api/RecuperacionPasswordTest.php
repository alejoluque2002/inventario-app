<?php

namespace Tests\Api;

use Tests\CasoApi;

final class RecuperacionPasswordTest extends CasoApi
{
    private function pedir(string $email, ?bool $ajax = true)
    {
        return $this->cliente->post('/backend/auth/forgot_password.php', ['email' => $email], $ajax);
    }

    private function restablecer(string $token, string $password)
    {
        return $this->cliente->post('/backend/auth/reset_password.php', [
            'token' => $token, 'password_nuevo' => $password,
        ]);
    }

    private function filasDeEnlaces(): int
    {
        return (int) $this->servidor->pdo()->query('SELECT COUNT(*) FROM password_resets')->fetchColumn();
    }

    // --- Solicitud del enlace ---

    public function testRechazaUnEmailMalFormado(): void
    {
        $respuesta = $this->pedir('esto-no-es-un-email');

        $this->assertSame(400, $respuesta->estado);
        $this->assertSame([], $this->correos());
    }

    public function testAvisaSiElEmailNoExiste(): void
    {
        $respuesta = $this->pedir('nadie@ejemplo.com');

        $this->assertSame(404, $respuesta->estado);
        $this->assertFalse($respuesta->json['success']);
        $this->assertStringContainsString('No existe ninguna cuenta', $respuesta->mensaje());
        $this->assertSame([], $this->correos(), 'No debe enviarse nada');
        $this->assertSame(0, $this->filasDeEnlaces());
    }

    public function testExigeLaCabeceraContraCsrf(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1');

        $this->assertSame(403, $this->pedir('ana@ejemplo.com', false)->estado);
        $this->assertSame([], $this->correos());
    }

    public function testEnviaUnEnlaceYSoloGuardaSuHash(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1');

        $respuesta = $this->pedir('ana@ejemplo.com');

        $this->assertSame(200, $respuesta->estado);
        $this->assertTrue($respuesta->json['success']);

        $correos = $this->correos();
        $this->assertCount(1, $correos);
        $this->assertSame('ana@ejemplo.com', $correos[0]['para']);
        $this->assertStringContainsString(
            'http://inventario.test/frontend/restablecer-password.html#token=',
            $correos[0]['cuerpo']
        );

        $token = $this->ultimoToken();
        $fila = $this->servidor->pdo()->query('SELECT token_hash, expira_en FROM password_resets')->fetch(\PDO::FETCH_ASSOC);

        $this->assertSame(hash('sha256', $token), $fila['token_hash']);
        $this->assertNotSame($token, $fila['token_hash']);

        // Caduca en unos 30 minutos
        $segundos = strtotime($fila['expira_en']) - time();
        $this->assertGreaterThan(25 * 60, $segundos);
        $this->assertLessThanOrEqual(30 * 60, $segundos);
    }

    public function testUnSegundoEnlaceInvalidaElPrimero(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1');

        $this->pedir('ana@ejemplo.com');
        $primero = $this->ultimoToken();

        $this->pedir('ana@ejemplo.com');
        $segundo = $this->ultimoToken();

        $this->assertNotSame($primero, $segundo);
        $this->assertSame(1, $this->filasDeEnlaces());
        $this->assertSame(400, $this->restablecer($primero, 'clave-nueva-22')->estado);
        $this->assertSame(200, $this->restablecer($segundo, 'clave-nueva-22')->estado);
    }

    public function testLimiteDeTresSolicitudesPorEmail(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1');

        for ($i = 1; $i <= 3; $i++) {
            $this->assertSame(200, $this->pedir('ana@ejemplo.com')->estado, "Solicitud $i");
        }

        $cuarta = $this->pedir('ana@ejemplo.com');

        $this->assertSame(429, $cuarta->estado);
        $this->assertCount(3, $this->correos());
    }

    public function testLimiteDeDiezSolicitudesPorIp(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->assertSame(404, $this->pedir("nadie$i@ejemplo.com")->estado, "Solicitud $i");
        }

        $this->assertSame(429, $this->pedir('nadie11@ejemplo.com')->estado);
    }

    // --- Elegir la contraseña nueva ---

    public function testRestablecerConUnEnlaceValido(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'temporal-123', 'admin', true, 'Ana Ruiz');
        $this->pedir('ana@ejemplo.com');
        $token = $this->ultimoToken();

        $respuesta = $this->restablecer($token, 'clave-nueva-22');

        $this->assertSame(200, $respuesta->estado);
        $this->assertTrue($respuesta->json['success']);

        // La contraseña nueva vale, la antigua no, y ya no se pide cambiarla
        $otro = $this->servidor->cliente();
        $this->assertSame(401, $this->entrar('ana@ejemplo.com', 'temporal-123', $otro)->estado);

        $login = $this->entrar('ana@ejemplo.com', 'clave-nueva-22', $otro);
        $this->assertSame(200, $login->estado);
        $this->assertFalse($login->json['debe_cambiar_password']);

        // El enlace se consume y no hay más pendientes
        $this->assertSame(0, $this->filasDeEnlaces());

        // Queda registrado en la actividad
        $log = $this->servidor->pdo()->query("SELECT accion, detalle FROM logs")->fetch(\PDO::FETCH_ASSOC);
        $this->assertSame('EDITAR', $log['accion']);
        $this->assertStringContainsString('Ana Ruiz', $log['detalle']);

        // Y se avisa por email del cambio (se envía tras responder)
        $correos = $this->esperarCorreos(2);
        $this->assertCount(2, $correos);
        $this->assertStringContainsString('contraseña se ha cambiado', $correos[1]['asunto']);
    }

    public function testElEnlaceSoloSirveUnaVez(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1');
        $this->pedir('ana@ejemplo.com');
        $token = $this->ultimoToken();

        $this->assertSame(200, $this->restablecer($token, 'clave-nueva-22')->estado);

        $segunda = $this->restablecer($token, 'otra-distinta-33');

        $this->assertSame(400, $segunda->estado);
        $this->assertStringContainsString('no es válido o ha caducado', $segunda->mensaje());
        $this->assertTrue(password_verify('clave-nueva-22', $this->hashActual('ana@ejemplo.com')));
    }

    public function testUnEnlaceCaducadoNoSirve(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1');
        $this->pedir('ana@ejemplo.com');
        $token = $this->ultimoToken();

        $this->servidor->pdo()->exec("UPDATE password_resets SET expira_en = '2000-01-01 00:00:00'");

        $this->assertSame(400, $this->restablecer($token, 'clave-nueva-22')->estado);
        $this->assertTrue(password_verify('clave-segura-1', $this->hashActual('ana@ejemplo.com')), 'No debe cambiar');
    }

    public function testTokensInventadosOMalFormadosNoSirven(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1');

        $this->assertSame(400, $this->restablecer(str_repeat('a', 64), 'clave-nueva-22')->estado, 'inexistente');
        $this->assertSame(400, $this->restablecer('abc', 'clave-nueva-22')->estado, 'formato');
        $this->assertSame(400, $this->restablecer("' OR 1=1 --", 'clave-nueva-22')->estado, 'inyección');
        $this->assertTrue(password_verify('clave-segura-1', $this->hashActual('ana@ejemplo.com')));
    }

    public function testUnaContrasenaInvalidaNoConsumeElEnlace(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1');
        $this->pedir('ana@ejemplo.com');
        $token = $this->ultimoToken();

        $this->assertSame(400, $this->restablecer($token, 'corta')->estado);
        $this->assertSame(400, $this->restablecer($token, str_repeat('a', 73))->estado);

        $this->assertSame(200, $this->restablecer($token, 'clave-nueva-22')->estado, 'El enlace sigue valiendo');
    }

    public function testRestablecerExigeLaCabeceraContraCsrf(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1');
        $this->pedir('ana@ejemplo.com');
        $token = $this->ultimoToken();

        $respuesta = $this->cliente->post(
            '/backend/auth/reset_password.php',
            ['token' => $token, 'password_nuevo' => 'clave-nueva-22'],
            false
        );

        $this->assertSame(403, $respuesta->estado);
        $this->assertTrue(password_verify('clave-segura-1', $this->hashActual('ana@ejemplo.com')));
    }

    public function testLimiteDeIntentosAlRestablecer(): void
    {
        for ($i = 1; $i <= 10; $i++) {
            $this->assertSame(400, $this->restablecer(str_repeat('b', 64), 'clave-nueva-22')->estado, "Intento $i");
        }

        $this->assertSame(429, $this->restablecer(str_repeat('b', 64), 'clave-nueva-22')->estado);
    }

    public function testNoDevuelveElTokenEnLaRespuesta(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1');

        $respuesta = $this->pedir('ana@ejemplo.com');
        $token = $this->ultimoToken();

        $this->assertStringNotContainsString($token, $respuesta->cuerpo);
    }
}
