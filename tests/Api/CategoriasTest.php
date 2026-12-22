<?php

namespace Tests\Api;

use Tests\CasoApi;
use Tests\Support\Cliente;

final class CategoriasTest extends CasoApi
{
    private const PRODUCTOS = '/backend/api/productos.php';
    private const CATEGORIAS = '/backend/api/categorias.php';

    protected function setUp(): void
    {
        parent::setUp();

        $this->crearUsuario('admin@test.local', 'Secreta123!', 'admin');
        $this->entrar('admin@test.local', 'Secreta123!');
    }

    /** @return array<string,mixed> */
    private function producto(string $categoria, array $extra = []): array
    {
        return array_merge([
            'nombre' => 'Teclado', 'precio' => 10, 'stock' => 20, 'stock_minimo' => 5,
            'categoria' => $categoria,
        ], $extra);
    }

    private function crear(string $categoria, array $extra = []): void
    {
        $respuesta = $this->cliente->post(self::PRODUCTOS, $this->producto($categoria, $extra));
        $this->assertSame(200, $respuesta->estado, $respuesta->cuerpo);
    }

    /** @return array<int,array<string,mixed>> */
    private function categorias(): array
    {
        return (array) $this->cliente->get(self::CATEGORIAS)->json;
    }

    private function entrarComoEmpleado(): Cliente
    {
        $this->crearUsuario('empleado@test.local', 'Secreta123!');
        $cliente = $this->servidor->cliente();
        $this->entrar('empleado@test.local', 'Secreta123!', $cliente);

        return $cliente;
    }

    public function testElProductoDevuelveElNombreDeSuCategoria(): void
    {
        $this->crear('Periféricos');

        $productos = $this->cliente->get(self::PRODUCTOS)->json;

        $this->assertSame('Periféricos', $productos[0]['categoria']);
    }

    public function testNoSeDuplicaUnaCategoriaPorMayusculasOEspacios(): void
    {
        $this->crear('Cables');
        $this->crear('  cables ', ['nombre' => 'HDMI']);

        $categorias = $this->categorias();

        $this->assertCount(1, $categorias);
        $this->assertSame(2, (int) $categorias[0]['productos']);
    }

    public function testRenombrarCambiaLaCategoriaDeSusProductos(): void
    {
        $this->crear('Cable');
        $id = $this->categorias()[0]['id'];

        $respuesta = $this->cliente->put(self::CATEGORIAS . "?id=$id", ['nombre' => 'Cables']);

        $this->assertSame(200, $respuesta->estado, $respuesta->cuerpo);
        $this->assertSame('Cables', $this->cliente->get(self::PRODUCTOS)->json[0]['categoria']);
    }

    public function testNoSeRenombraAUnNombreQueYaExiste(): void
    {
        $this->crear('Cables');
        $this->crear('Monitores', ['nombre' => 'Monitor']);
        $id = $this->categorias()[1]['id'];

        $respuesta = $this->cliente->put(self::CATEGORIAS . "?id=$id", ['nombre' => 'cables']);

        $this->assertSame(409, $respuesta->estado);
    }

    public function testSoloSeEliminaUnaCategoriaSinProductos(): void
    {
        $this->crear('Cables');
        $id = $this->categorias()[0]['id'];

        $this->assertSame(409, $this->cliente->delete(self::CATEGORIAS . "?id=$id")->estado);

        $idProducto = $this->cliente->get(self::PRODUCTOS)->json[0]['id'];
        $this->cliente->delete(self::PRODUCTOS . "?id=$idProducto");

        $this->assertSame(200, $this->cliente->delete(self::CATEGORIAS . "?id=$id")->estado);
        $this->assertSame([], $this->categorias());
    }

    public function testElEmpleadoPuedeVerPeroNoModificar(): void
    {
        $this->crear('Cables');
        $id = $this->categorias()[0]['id'];
        $empleado = $this->entrarComoEmpleado();

        $this->assertSame(200, $empleado->get(self::CATEGORIAS)->estado);
        $this->assertSame(403, $empleado->put(self::CATEGORIAS . "?id=$id", ['nombre' => 'Otra'])->estado);
        $this->assertSame(403, $empleado->delete(self::CATEGORIAS . "?id=$id")->estado);
    }

    public function testSinSesionNoHayAcceso(): void
    {
        $this->assertSame(401, $this->servidor->cliente()->get(self::CATEGORIAS)->estado);
    }

    public function testUnGuardadoFallidoNoDejaCategoriasHuerfanas(): void
    {
        $this->crear('Cables', ['codigo_barras' => '123']);

        $respuesta = $this->cliente->post(
            self::PRODUCTOS,
            $this->producto('Nueva', ['codigo_barras' => '123'])
        );

        $this->assertSame(409, $respuesta->estado, $respuesta->cuerpo);
        $this->assertCount(1, $this->categorias());
    }
}
