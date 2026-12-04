-- ============================================
-- Migración 006 — Recuperación de contraseña por email
--                 Tabla de enlaces de restablecimiento de un solo uso.
--                 Solo se guarda el hash SHA-256 del token, nunca el token.
-- Hacer copia de seguridad antes (scripts\backup-db.ps1).
-- Es idempotente: si la tabla ya existe, no hace nada.
-- ============================================
USE inventario_db;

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
