<?php

// Categorías de productos.
// GET: cualquier usuario autenticado. PUT (renombrar) y DELETE: solo admin.
// No hay POST: una categoría nueva se crea al guardar un producto con ese nombre.

require_once __DIR__ . '/../auth/protect.php';

header("Content-Type: application/json");

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/categoria.php';
require_once __DIR__ . '/../models/log.php';

$database = new Database();
$db = $database->connect();

$categoria = new Categoria($db);
$log = new Log($db);

$metodo = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($metodo === 'GET') {
    responderJson(200, $categoria->obtenerTodas());
    exit;
}

if ($metodo !== 'PUT' && $metodo !== 'DELETE') {
    responderJson(405, ["success" => false, "message" => "Método no permitido"]);
    exit;
}

if (($_SESSION['usuario_rol'] ?? '') !== 'admin') {
    responderJson(403, ["success" => false, "message" => "No autorizado"]);
    exit;
}

/** Registra en el log de actividad sin que un fallo del log rompa la operación ya realizada */
function registrarActividad($log, $accion, $detalle)
{
    try {
        $log->registrar($_SESSION['usuario_id'], $_SESSION['usuario_nombre'], $accion, $detalle);
    } catch (Throwable $e) {
        error_log("No se pudo registrar la actividad: " . $e->getMessage());
    }
}

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($id === false) {
    responderJson(400, ["success" => false, "message" => "ID de categoría inválido"]);
    exit;
}

$actual = $categoria->obtenerPorId($id);

if (!$actual) {
    responderJson(404, ["success" => false, "message" => "Categoría no encontrada"]);
    exit;
}

if ($metodo === 'PUT') {

    $data = json_decode(file_get_contents("php://input"), true);
    $nombre = is_array($data) && is_string($data['nombre'] ?? null) ? trim($data['nombre']) : '';

    if ($nombre === '' || mb_strlen($nombre) > 100) {
        responderJson(400, ["success" => false, "message" => "El nombre debe tener entre 1 y 100 caracteres"]);
        exit;
    }

    try {
        $categoria->renombrar($id, $nombre);
    } catch (PDOException $e) {
        if (esErrorDuplicado($e)) {
            responderJson(409, ["success" => false, "message" => "Ya existe una categoría con ese nombre"]);
            exit;
        }
        throw $e;
    }

    registrarActividad($log, 'EDITAR', "Categoría renombrada: " . $actual['nombre'] . " -> " . $nombre);
    responderJson(200, ["success" => true]);
    exit;
}

// DELETE
$enUso = $categoria->contarProductos($id);

if ($enUso > 0) {
    responderJson(409, [
        "success" => false,
        "message" => "No se puede eliminar: la usan {$enUso} producto(s)"
    ]);
    exit;
}

$categoria->eliminar($id);

registrarActividad($log, 'ELIMINAR', "Categoría eliminada: " . $actual['nombre']);
responderJson(200, ["success" => true]);
