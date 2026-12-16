<?php

namespace Tests;

use PHPUnit\Framework\TestCase;
use Tests\Support\Cliente;
use Tests\Support\ServidorApp;

/** Base de los tests de la API: servidor compartido, estado limpio y utilidades. */
abstract class CasoApi extends TestCase
{
    protected ServidorApp $servidor;
    protected Cliente $cliente;

    protected function setUp(): void
    {
        $this->servidor = ServidorApp::iniciar();
        $this->servidor->reiniciar();
        $this->cliente = $this->servidor->cliente();
    }

    protected function crearUsuario(
        string $email,
        string $password,
        string $rol = 'empleado',
        bool $debeCambiar = false,
        string $nombre = 'Usuario de prueba'
    ): int {
        $pdo = $this->servidor->pdo();
        $stmt = $pdo->prepare(
            'INSERT INTO usuarios (nombre, email, password, rol, debe_cambiar_password)
             VALUES (:nombre, :email, :password, :rol, :debe)'
        );
        $stmt->execute([
            ':nombre'   => $nombre,
            ':email'    => $email,
            ':password' => password_hash($password, PASSWORD_DEFAULT),
            ':rol'      => $rol,
            ':debe'     => $debeCambiar ? 1 : 0,
        ]);

        return (int) $pdo->lastInsertId();
    }

    protected function entrar(string $email, string $password, ?Cliente $cliente = null)
    {
        return ($cliente ?? $this->cliente)->post('/backend/auth/login.php', [
            'email' => $email, 'password' => $password,
        ]);
    }

    /** @return array<int,array{para:string,asunto:string,cuerpo:string}> */
    protected function correos(): array
    {
        if (!is_file($this->servidor->buzon)) {
            return [];
        }

        $lineas = file($this->servidor->buzon, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];

        return array_map(fn ($l) => json_decode($l, true), $lineas);
    }

    /** Espera a que haya al menos $cantidad correos (algunos se envían tras responder). */
    protected function esperarCorreos(int $cantidad, float $segundos = 5.0): array
    {
        $limite = microtime(true) + $segundos;

        do {
            $correos = $this->correos();

            if (count($correos) >= $cantidad) {
                return $correos;
            }

            usleep(100000);
        } while (microtime(true) < $limite);

        return $this->correos();
    }

    /** Token del último correo de recuperación enviado. */
    protected function ultimoToken(): string
    {
        $correos = $this->correos();
        $this->assertNotEmpty($correos, 'No se envió ningún correo');

        $cuerpo = end($correos)['cuerpo'];
        $this->assertSame(1, preg_match('/#token=([a-f0-9]{64})/', $cuerpo, $m), 'El correo no trae un enlace con token');

        return $m[1];
    }

    protected function hashActual(string $email): string
    {
        $stmt = $this->servidor->pdo()->prepare('SELECT password FROM usuarios WHERE email = :email');
        $stmt->execute([':email' => $email]);

        return (string) $stmt->fetchColumn();
    }
}
