-- ============================================
-- Migración 007 — Categorías como tabla propia
--                 productos.categoria (texto) pasa a productos.categoria_id.
-- Hacer copia de seguridad antes (scripts\backup-db.ps1).
-- Ejecutar UNA sola vez.
-- ============================================
SET NAMES utf8mb4;
USE inventario_db;

CREATE TABLE IF NOT EXISTS categorias (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nombre     VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_categorias_nombre (nombre)
) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- Una categoría por cada texto distinto (sin distinguir mayúsculas ni espacios sobrantes).
-- Los productos sin categoría quedan en "Sin categoría".
INSERT IGNORE INTO categorias (nombre)
SELECT COALESCE(NULLIF(TRIM(categoria), ''), 'Sin categoría')
FROM productos
ORDER BY id;

ALTER TABLE productos ADD COLUMN IF NOT EXISTS categoria_id INT NULL AFTER codigo_barras;

UPDATE productos p
JOIN categorias c
  ON c.nombre = CONVERT(COALESCE(NULLIF(TRIM(p.categoria), ''), 'Sin categoría') USING utf8mb4) COLLATE utf8mb4_unicode_ci
SET p.categoria_id = c.id;

-- Si algún producto se hubiera quedado sin categoría, este paso falla
-- y la columna antigua NO se borra.
ALTER TABLE productos MODIFY categoria_id INT NOT NULL;

ALTER TABLE productos
    ADD CONSTRAINT fk_productos_categoria
    FOREIGN KEY (categoria_id) REFERENCES categorias(id);

ALTER TABLE productos DROP COLUMN categoria;
