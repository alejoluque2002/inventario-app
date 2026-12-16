-- Esquema mínimo en SQLite para los tests de la API (autenticación y usuarios).
-- No sustituye a database/schema.sql: solo contiene lo que ejercitan los tests.

CREATE TABLE usuarios (
    id                     INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre                 TEXT NOT NULL,
    email                  TEXT NOT NULL UNIQUE,
    password               TEXT NOT NULL,
    rol                    TEXT NOT NULL DEFAULT 'empleado',
    debe_cambiar_password  INTEGER NOT NULL DEFAULT 0,
    created_at             TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE logs (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario_id      INTEGER NULL,
    usuario_nombre  TEXT NOT NULL,
    accion          TEXT NOT NULL,
    detalle         TEXT,
    created_at      TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE password_resets (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    usuario_id  INTEGER NOT NULL,
    token_hash  TEXT NOT NULL UNIQUE,
    expira_en   TEXT NOT NULL,
    created_at  TEXT DEFAULT CURRENT_TIMESTAMP
);
