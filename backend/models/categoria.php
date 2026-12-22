<?php

class Categoria
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    /** Categorías por orden alfabético, con el número de productos de cada una */
    public function obtenerTodas()
    {
        $stmt = $this->conn->query(
            "SELECT c.id, c.nombre, COUNT(p.id) AS productos
             FROM categorias c
             LEFT JOIN productos p ON p.categoria_id = c.id
             GROUP BY c.id, c.nombre
             ORDER BY c.nombre"
        );

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /** Devuelve la categoría como array o false si no existe */
    public function obtenerPorId($id)
    {
        $stmt = $this->conn->prepare("SELECT id, nombre FROM categorias WHERE id = :id");
        $stmt->execute([':id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /** ID de la categoría con ese nombre; la crea si no existe */
    public function obtenerOCrear($nombre)
    {
        $nombre = trim($nombre);
        $id = $this->buscarId($nombre);

        if ($id !== null) {
            return $id;
        }

        try {
            $stmt = $this->conn->prepare("INSERT INTO categorias (nombre) VALUES (:nombre)");
            $stmt->execute([':nombre' => $nombre]);
        } catch (PDOException $e) {
            // Otra petición la ha creado a la vez (FOR UPDATE lee la fila ya confirmada)
            $id = (string) $e->getCode() === '23000' ? $this->buscarId($nombre, true) : null;

            if ($id === null) {
                throw $e;
            }

            return $id;
        }

        return (int) $this->conn->lastInsertId();
    }

    private function buscarId($nombre, $bloquear = false)
    {
        $sql = "SELECT id FROM categorias WHERE nombre = :nombre";

        if ($bloquear && $this->conn->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $sql .= " FOR UPDATE";
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':nombre' => $nombre]);
        $id = $stmt->fetchColumn();

        return $id === false ? null : (int) $id;
    }

    public function renombrar($id, $nombre)
    {
        $stmt = $this->conn->prepare("UPDATE categorias SET nombre = :nombre WHERE id = :id");

        return $stmt->execute([':nombre' => trim($nombre), ':id' => $id]);
    }

    public function contarProductos($id)
    {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM productos WHERE categoria_id = :id");
        $stmt->execute([':id' => $id]);

        return (int) $stmt->fetchColumn();
    }

    public function eliminar($id)
    {
        $stmt = $this->conn->prepare("DELETE FROM categorias WHERE id = :id");

        return $stmt->execute([':id' => $id]);
    }
}
