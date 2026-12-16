<?php

namespace Tests\Api;

use Tests\CasoApi;

final class ControlAccesoTest extends CasoApi
{
    public function testSinSesionNoSePuedenVerLosUsuarios(): void
    {
        $this->assertSame(401, $this->cliente->get('/backend/api/usuarios.php')->estado);
    }

    public function testUnEmpleadoNoPuedeVerLosUsuarios(): void
    {
        $this->crearUsuario('luis@ejemplo.com', 'clave-segura-1', 'empleado');
        $this->entrar('luis@ejemplo.com', 'clave-segura-1');

        $respuesta = $this->cliente->get('/backend/api/usuarios.php');

        $this->assertSame(403, $respuesta->estado);
        $this->assertFalse($respuesta->json['success']);
    }

    public function testUnAdministradorVeLosUsuariosSinSusContrasenas(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1', 'admin');
        $this->crearUsuario('luis@ejemplo.com', 'otra-segura-22', 'empleado');
        $this->entrar('ana@ejemplo.com', 'clave-segura-1');

        $respuesta = $this->cliente->get('/backend/api/usuarios.php');

        $this->assertSame(200, $respuesta->estado);
        $this->assertCount(2, $respuesta->json);
        $this->assertArrayNotHasKey('password', $respuesta->json[0]);
        $this->assertStringNotContainsString('$2y$', $respuesta->cuerpo);
    }

    public function testUnEmpleadoNoPuedeRegistrarUsuarios(): void
    {
        $this->crearUsuario('luis@ejemplo.com', 'clave-segura-1', 'empleado');
        $this->entrar('luis@ejemplo.com', 'clave-segura-1');

        $respuesta = $this->cliente->post('/backend/auth/register.php', [
            'nombre' => 'Nuevo', 'email' => 'nuevo@ejemplo.com', 'password' => 'clave-segura-9', 'rol' => 'admin',
        ]);

        $this->assertSame(403, $respuesta->estado);
    }

    public function testElAdministradorRegistraUsuariosConCambioDeContrasenaObligatorio(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1', 'admin');
        $this->entrar('ana@ejemplo.com', 'clave-segura-1');

        $alta = $this->cliente->post('/backend/auth/register.php', [
            'nombre' => 'Nuevo', 'email' => 'nuevo@ejemplo.com', 'password' => 'temporal-123', 'rol' => 'empleado',
        ]);

        $this->assertSame(200, $alta->estado, $alta->cuerpo);

        $otro = $this->servidor->cliente();
        $login = $this->entrar('nuevo@ejemplo.com', 'temporal-123', $otro);

        $this->assertTrue($login->json['debe_cambiar_password']);
    }

    public function testNoSePermiteRegistrarUnEmailRepetidoNiUnRolInvalido(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'clave-segura-1', 'admin');
        $this->entrar('ana@ejemplo.com', 'clave-segura-1');

        $repetido = $this->cliente->post('/backend/auth/register.php', [
            'nombre' => 'Otra', 'email' => 'ana@ejemplo.com', 'password' => 'clave-segura-9', 'rol' => 'empleado',
        ]);
        $rolInvalido = $this->cliente->post('/backend/auth/register.php', [
            'nombre' => 'Otro', 'email' => 'otro@ejemplo.com', 'password' => 'clave-segura-9', 'rol' => 'superadmin',
        ]);

        $this->assertSame(409, $repetido->estado);
        $this->assertSame(400, $rolInvalido->estado);
    }

    public function testConContrasenaTemporalSoloSePermiteCambiarla(): void
    {
        $this->crearUsuario('ana@ejemplo.com', 'temporal-123', 'admin', true);

        $login = $this->entrar('ana@ejemplo.com', 'temporal-123');
        $this->assertTrue($login->json['debe_cambiar_password']);

        $bloqueada = $this->cliente->get('/backend/api/usuarios.php');

        $this->assertSame(403, $bloqueada->estado);
        $this->assertTrue($bloqueada->json['cambio_password_obligatorio']);

        // La consulta de sesión sí está permitida y avisa del cambio pendiente
        $sesion = $this->cliente->get('/backend/auth/check_auth.php');

        $this->assertSame(200, $sesion->estado);
        $this->assertTrue($sesion->json['usuario']['debe_cambiar_password']);
    }
}
