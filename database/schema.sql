-- ============================================
-- Sistema de Gestión de Inventario
-- Schema de base de datos (instalación desde cero)
-- ============================================
-- Si ya tienes una base de datos creada con una versión anterior,
-- NO ejecutes este archivo: usa database/migrations/.
--
-- Después de importarlo, crea el primer administrador desde la terminal:
--   php database/crear_admin.php "Nombre" email@dominio.com
-- (te pedirá la contraseña; no se guarda ninguna contraseña por defecto)
-- ============================================

CREATE DATABASE IF NOT EXISTS inventario_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

SET NAMES utf8mb4;
USE inventario_db;

-- ============================================
-- Tabla: usuarios
-- ============================================

CREATE TABLE IF NOT EXISTS usuarios (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nombre     VARCHAR(100) NOT NULL,
    email      VARCHAR(150) NOT NULL UNIQUE,
    password   VARCHAR(255) NOT NULL,
    rol        ENUM('admin', 'empleado') NOT NULL DEFAULT 'empleado',
    debe_cambiar_password TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- Tabla: categorias
-- ============================================

CREATE TABLE IF NOT EXISTS categorias (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    nombre     VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_categorias_nombre (nombre)
) DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;

-- ============================================
-- Tabla: productos
-- ============================================

CREATE TABLE IF NOT EXISTS productos (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nombre        VARCHAR(150) NOT NULL,
    descripcion   TEXT,
    precio        DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    stock         INT NOT NULL DEFAULT 0,
    stock_minimo  INT NOT NULL DEFAULT 5,
    codigo_barras VARCHAR(50) NULL,
    categoria_id  INT NOT NULL,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_productos_codigo_barras (codigo_barras),
    CONSTRAINT fk_productos_categoria
        FOREIGN KEY (categoria_id) REFERENCES categorias(id)
);

-- ============================================
-- Tabla: logs (registro de actividad)
-- usuario_id es NULL cuando la acción la hace una API key
-- ============================================

CREATE TABLE IF NOT EXISTS logs (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id     INT NULL,
    usuario_nombre VARCHAR(100) NOT NULL,
    accion         VARCHAR(50) NOT NULL,
    detalle        TEXT,
    created_at     TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_logs_created_at (created_at)
);

-- ============================================
-- Tabla: password_resets
-- Enlaces de recuperación de contraseña (un solo uso, caducan a los 30 min).
-- Solo se guarda el hash SHA-256 del token.
-- ============================================

CREATE TABLE IF NOT EXISTS password_resets (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expira_en  DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    KEY idx_password_resets_usuario (usuario_id),
    CONSTRAINT fk_password_resets_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- ============================================
-- Tabla: api_keys
-- Las claves se crean desde la app (sección API Keys, solo admin).
-- Solo se guarda el hash SHA-256 y un prefijo para identificarlas;
-- la clave completa se muestra una única vez al crearla.
-- ============================================

CREATE TABLE IF NOT EXISTS api_keys (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    nombre        VARCHAR(100) NOT NULL,
    key_prefix    VARCHAR(12) NOT NULL DEFAULT '',
    key_hash      CHAR(64) NOT NULL UNIQUE,
    permisos      ENUM('lectura', 'escritura', 'completo') NOT NULL DEFAULT 'lectura',
    activa        TINYINT(1) NOT NULL DEFAULT 1,
    expires_at    DATE NULL,
    last_used_at  DATETIME NULL,
    limite_minuto INT NOT NULL DEFAULT 60,
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ============================================
-- Tabla: movimientos_stock (historial de cambios de stock)
-- producto_id y usuario_id son NULL cuando el producto se ha borrado
-- o el cambio lo hizo una API key
-- ============================================

CREATE TABLE IF NOT EXISTS movimientos_stock (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    producto_id     INT NULL,
    producto_nombre VARCHAR(150) NOT NULL,
    usuario_id      INT NULL,
    usuario_nombre  VARCHAR(100) NOT NULL,
    tipo            ENUM('alta', 'entrada', 'salida', 'baja') NOT NULL,
    origen          ENUM('web', 'scanner', 'api') NOT NULL DEFAULT 'web',
    stock_anterior  INT NOT NULL,
    stock_nuevo     INT NOT NULL,
    diferencia      INT NOT NULL,
    created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_mov_producto (producto_id, created_at),
    KEY idx_mov_created (created_at)
);

-- ============================================
-- Productos de ejemplo
-- ============================================

INSERT IGNORE INTO categorias (id, nombre) VALUES
(1, 'Periféricos'),
(2, 'Monitores'),
(3, 'Cables'),
(4, 'Accesorios');

INSERT INTO productos (nombre, descripcion, precio, stock, stock_minimo, categoria_id) VALUES
('Teclado mecánico',   'Teclado con switches Cherry MX Red',            89.99, 15, 5, 1),
('Ratón inalámbrico',  'Ratón ergonómico con batería de larga duración', 34.50, 30, 5, 1),
('Monitor 24"',        'Monitor Full HD IPS 75Hz',                      179.00,  8, 3, 2),
('Cable HDMI 2m',      'Cable HDMI 2.0 4K compatible',                    7.99, 50, 10, 3),
('Hub USB-C',          'Hub 7 en 1 con HDMI y USB 3.0',                  24.99,  4, 5, 4);
