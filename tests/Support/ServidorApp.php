<?php

namespace Tests\Support;

use PDO;

/**
 * Levanta la aplicación real con el servidor integrado de PHP, con:
 *  - una base de datos SQLite temporal (DB_DSN),
 *  - un .env propio (INVENTARIO_ENV_FILE), sin tocar el de desarrollo,
 *  - los correos guardados en un fichero en vez de enviarse (MAIL_ARCHIVO_PRUEBAS),
 *  - su propia carpeta temporal, para que los límites de intentos no se mezclen.
 * Nunca usa MySQL ni las credenciales de inventario_db.
 */
final class ServidorApp
{
    private static ?self $instancia = null;

    public string $url;
    public string $directorio;
    public string $baseDatos;
    public string $buzon;
    private string $temporal;
    /** @var resource|null */
    private $proceso = null;

    public static function iniciar(): self
    {
        if (self::$instancia === null) {
            self::$instancia = new self();
            register_shutdown_function([self::$instancia, 'detener']);
        }

        return self::$instancia;
    }

    private function __construct()
    {
        $raiz = dirname(__DIR__, 2);
        $this->directorio = str_replace('\\', '/', sys_get_temp_dir()) . '/inventario-tests-' . bin2hex(random_bytes(4));
        $this->temporal = $this->directorio . '/tmp';
        $this->baseDatos = $this->directorio . '/test.sqlite';
        $this->buzon = $this->directorio . '/correos.jsonl';

        mkdir($this->temporal, 0777, true);
        mkdir($this->directorio . '/sesiones', 0777, true);

        $pdo = new PDO('sqlite:' . $this->baseDatos);
        $pdo->exec((string) file_get_contents(__DIR__ . '/../schema_sqlite.sql'));
        unset($pdo);

        $entorno = $this->directorio . '/.env.test';
        file_put_contents($entorno, implode("\n", [
            'DB_DSN=sqlite:' . $this->baseDatos,
            'APP_URL=http://inventario.test',
            'MAIL_ARCHIVO_PRUEBAS=' . $this->buzon,
            '',
        ]));

        $puerto = $this->puertoLibre();
        $this->url = "http://127.0.0.1:$puerto";

        $variables = array_merge(getenv(), [
            'INVENTARIO_ENV_FILE' => $entorno,
            'TMPDIR' => $this->temporal,
            'TMP'    => $this->temporal,
            'TEMP'   => $this->temporal,
        ]);

        $this->proceso = proc_open(
            [
                PHP_BINARY, '-S', "127.0.0.1:$puerto", '-t', $raiz,
                '-d', 'session.save_path=' . $this->directorio . '/sesiones',
            ],
            [0 => ['pipe', 'r'], 1 => ['file', $this->directorio . '/servidor.log', 'a'], 2 => ['file', $this->directorio . '/servidor.log', 'a']],
            $pipes,
            $raiz,
            $variables
        );

        if (!is_resource($this->proceso)) {
            throw new \RuntimeException('No se pudo arrancar el servidor de pruebas');
        }

        $this->esperarArranque($puerto);
    }

    private function puertoLibre(): int
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0', $codigo, $texto);

        if ($socket === false) {
            throw new \RuntimeException("No hay puertos libres: $texto");
        }

        $nombre = stream_socket_get_name($socket, false);
        fclose($socket);

        return (int) substr((string) strrchr($nombre, ':'), 1);
    }

    private function esperarArranque(int $puerto): void
    {
        for ($i = 0; $i < 100; $i++) {
            $conexion = @fsockopen('127.0.0.1', $puerto, $codigo, $texto, 0.2);

            if ($conexion) {
                fclose($conexion);
                return;
            }

            usleep(100000);
        }

        throw new \RuntimeException('El servidor de pruebas no arrancó: ' . @file_get_contents($this->directorio . '/servidor.log'));
    }

    public function pdo(): PDO
    {
        $pdo = new PDO('sqlite:' . $this->baseDatos);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_TIMEOUT, 10);

        return $pdo;
    }

    /** Estado limpio antes de cada test: tablas vacías, sin límites de intentos y sin correos. */
    public function reiniciar(): void
    {
        $pdo = $this->pdo();
        $pdo->exec('DELETE FROM movimientos_stock; DELETE FROM productos; DELETE FROM categorias;');
        $pdo->exec('DELETE FROM password_resets; DELETE FROM logs; DELETE FROM usuarios;');
        $pdo->exec("DELETE FROM sqlite_sequence");

        foreach (glob($this->temporal . '/inventario_*') ?: [] as $fichero) {
            @unlink($fichero);
        }

        @unlink($this->buzon);
    }

    public function cliente(): Cliente
    {
        return new Cliente($this->url, $this->directorio);
    }

    public function detener(): void
    {
        if (is_resource($this->proceso)) {
            proc_terminate($this->proceso);
            proc_close($this->proceso);
            $this->proceso = null;
        }

        $this->borrar($this->directorio);
    }

    private function borrar(string $ruta): void
    {
        if (!is_dir($ruta)) {
            return;
        }

        foreach (scandir($ruta) ?: [] as $nombre) {
            if ($nombre === '.' || $nombre === '..') {
                continue;
            }

            $hijo = $ruta . '/' . $nombre;
            is_dir($hijo) ? $this->borrar($hijo) : @unlink($hijo);
        }

        @rmdir($ruta);
    }
}
