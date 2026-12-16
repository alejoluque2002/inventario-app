<?php

namespace Tests\Api;

use Tests\CasoApi;

final class LoginTest extends CasoApi
{
    public function testLoginCorrectoAbreSesion(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1', 'admin');

        $login = $this->entrar('ana@ejemplo.com', 'clave-segura-1');

        $this->assertSame(200, $login->estado);
        $this->assertTrue($login->json['success']);
        $this->assertFalse($login->json['debe_cambiar_password']);

        $sesion = $this->cliente->get('/backend/auth/check_auth.php');

        $this->assertSame(200, $sesion->estado);
        $this->assertTrue($sesion->json['authenticated']);
        $this->assertSame('admin', $sesion->json['usuario']['rol']);
    }

    public function testUsuarioInexistenteYContrasenaIncorrectaDanLaMismaRespuesta(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1');

        $malaClave = $this->entrar('ana@ejemplo.com', 'otra-clave-123');
        $noExiste  = $this->entrar('nadie@ejemplo.com', 'otra-clave-123');

        $this->assertSame(401, $malaClave->estado);
        $this->assertSame(401, $noExiste->estado);
        $this->assertSame($malaClave->mensaje(), $noExiste->mensaje());
        $this->assertSame('Credenciales incorrectas', $malaClave->mensaje());
    }

    public function testFaltanCampos(): void
    {
        $respuesta = $this->cliente->post('/backend/auth/login.php', ['email' => 'ana@ejemplo.com']);

        $this->assertSame(400, $respuesta->estado);
        $this->assertFalse($respuesta->json['success']);
    }

    public function testSoloAceptaPost(): void
    {
        $this->assertSame(405, $this->cliente->get('/backend/auth/login.php')->estado);
    }

    public function testExigeLaCabeceraContraCsrf(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1');

        $respuesta = $this->cliente->post(
            '/backend/auth/login.php',
            ['email' => 'ana@ejemplo.com', 'password' => 'clave-segura-1'],
            false
        );

        $this->assertSame(403, $respuesta->estado);
        $this->assertSame(401, $this->cliente->get('/backend/auth/check_auth.php')->estado, 'No debe abrirse sesión');
    }

    public function testBloqueoTrasCincoFallos(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1');

        for ($i = 1; $i <= 5; $i++) {
            $this->assertSame(401, $this->entrar('ana@ejemplo.com', 'mala-clave-' . $i)->estado, "Intento $i");
        }

        // Aunque ahora la contraseña sea la correcta, sigue bloqueado
        $bloqueado = $this->entrar('ana@ejemplo.com', 'clave-segura-1');

        $this->assertSame(429, $bloqueado->estado);
        $this->assertArrayHasKey('retry-after', $bloqueado->cabeceras);
    }

    public function testElBloqueoEsPorEmailYNoAfectaAOtrosUsuarios(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1');
        $this->crearUsuario('luis@ejemplo.com', 'otra-segura-22');

        for ($i = 1; $i <= 5; $i++) {
            $this->entrar('ana@ejemplo.com', 'mala-clave-' . $i);
        }

        $this->assertSame(200, $this->entrar('luis@ejemplo.com', 'otra-segura-22')->estado);
    }

    public function testLoginCorrectoReiniciaElContadorDeFallos(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1');

        for ($i = 1; $i <= 4; $i++) {
            $this->entrar('ana@ejemplo.com', 'mala-clave-' . $i);
        }

        $this->assertSame(200, $this->entrar('ana@ejemplo.com', 'clave-segura-1')->estado);

        // Con el contador a cero, otros 4 fallos no bloquean
        for ($i = 1; $i <= 4; $i++) {
            $this->assertSame(401, $this->entrar('ana@ejemplo.com', 'mala-clave-' . $i)->estado);
        }
    }

    public function testLogoutCierraLaSesion(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1');
        $this->entrar('ana@ejemplo.com', 'clave-segura-1');

        $this->assertSame(200, $this->cliente->post('/backend/auth/logout.php')->estado);

        $sesion = $this->cliente->get('/backend/auth/check_auth.php');

        $this->assertSame(401, $sesion->estado);
        $this->assertFalse($sesion->json['authenticated']);
    }

    public function testSinSesionNoHayAutenticacion(): void
    {
        $sesion = $this->cliente->get('/backend/auth/check_auth.php');

        $this->assertSame(401, $sesion->estado);
        $this->assertFalse($sesion->json['authenticated']);
    }
}
