-- ============================================
-- Migración 005 — Cambio de contraseña obligatorio
--                 Tras un alta o un restablecimiento hecho por un administrador,
--                 el usuario debe cambiar la contraseña temporal en su primer acceso.
-- EJECUTAR UNA SOLA VEZ y con copia de seguridad previa (mysqldump).
-- Los usuarios existentes no se ven afectados (valor 0).
-- ============================================
USE inventario_db;

-- Si falla con "Duplicate column", la migración ya se ejecutó: no sigas.
ALTER TABLE usuarios ADD COLUMN debe_cambiar_password TINYINT(1) NOT NULL DEFAULT 0 AFTER rol;
