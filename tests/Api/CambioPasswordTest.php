<?php

namespace Tests\Api;

use Tests\CasoApi;

final class CambioPasswordTest extends CasoApi
{
    private function cambiar(string $actual, string $nueva)
    {
        return $this->cliente->post('/backend/auth/change_password.php', [
            'password_actual' => $actual, 'password_nuevo' => $nueva,
        ]);
    }

    public function testRequiereSesion(): void
    {
        $this->assertSame(401, $this->cambiar('lo-que-sea-1', 'otra-clave-22')->estado);
    }

    public function testLaContrasenaActualDebeSerCorrecta(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1');
        $this->entrar('ana@ejemplo.com', 'clave-segura-1');

        $respuesta = $this->cambiar('no-es-esta-123', 'otra-clave-22');

        $this->assertSame(401, $respuesta->estado);
        $this->assertFalse($respuesta->json['success']);
        $this->assertTrue(password_verify('clave-segura-1', $this->hashActual('ana@ejemplo.com')), 'No debe cambiar');
    }

    public function testRechazaContrasenasNuevasInvalidas(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1');
        $this->entrar('ana@ejemplo.com', 'clave-segura-1');

        $this->assertSame(400, $this->cambiar('clave-segura-1', 'corta')->estado, 'menos de 8');
        $this->assertSame(400, $this->cambiar('clave-segura-1', str_repeat('a', 73))->estado, 'más de 72');
        $this->assertSame(400, $this->cambiar('clave-segura-1', 'clave-segura-1')->estado, 'igual a la actual');
    }

    public function testCambioCorrecto(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1', 'admin');
        $this->entrar('ana@ejemplo.com', 'clave-segura-1');

        $respuesta = $this->cambiar('clave-segura-1', 'clave-nueva-22');

        $this->assertSame(200, $respuesta->estado);
        $this->assertTrue($respuesta->json['success']);

        $otro = $this->servidor->cliente();

        $this->assertSame(401, $this->entrar('ana@ejemplo.com', 'clave-segura-1', $otro)->estado, 'La antigua ya no vale');
        $this->assertSame(200, $this->entrar('ana@ejemplo.com', 'clave-nueva-22', $otro)->estado, 'La nueva sí');
    }

    public function testCambiarLaTemporalLibraElAccesoYQuitaLaMarca(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'temporal-123', 'admin', true);
        $this->entrar('ana@ejemplo.com', 'temporal-123');

        $this->assertSame(403, $this->cliente->get('/backend/api/usuarios.php')->estado, 'Antes: bloqueado');

        $this->assertSame(200, $this->cambiar('temporal-123', 'clave-nueva-22')->estado);

        $this->assertSame(200, $this->cliente->get('/backend/api/usuarios.php')->estado, 'Después: acceso normal');

        $marca = $this->servidor->pdo()->query("SELECT debe_cambiar_password FROM usuarios WHERE email = 'ana@ejemplo.com'")->fetchColumn();
        $this->assertSame(0, (int) $marca);
    }

    public function testNoGuardaLaContrasenaEnClaro(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1');
        $this->entrar('ana@ejemplo.com', 'clave-segura-1');
        $this->cambiar('clave-segura-1', 'clave-nueva-22');

        $hash = $this->hashActual('ana@ejemplo.com');

        $this->assertStringStartsWith('$2y$', $hash);
        $this->assertStringNotContainsString('clave-nueva-22', $hash);
    }
}
