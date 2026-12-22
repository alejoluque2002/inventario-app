-- Esquema mínimo en SQLite para los tests de la API (autenticación, usuarios, productos y categorías).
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

CREATE TABLE categorias (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre      TEXT NOT NULL UNIQUE COLLATE NOCASE,
    created_at  TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE productos (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    nombre         TEXT NOT NULL,
    descripcion    TEXT,
    precio         REAL NOT NULL DEFAULT 0,
    stock          INTEGER NOT NULL DEFAULT 0,
    stock_minimo   INTEGER NOT NULL DEFAULT 5,
    codigo_barras  TEXT UNIQUE,
    categoria_id   INTEGER NOT NULL REFERENCES categorias(id),
    created_at     TEXT DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE movimientos_stock (
    id              INTEGER PRIMARY KEY AUTOINCREMENT,
    producto_id     INTEGER NULL,
    producto_nombre TEXT NOT NULL,
    usuario_id      INTEGER NULL,
    usuario_nombre  TEXT NOT NULL,
    tipo            TEXT NOT NULL,
    origen          TEXT NOT NULL DEFAULT 'web',
    stock_anterior  INTEGER NOT NULL,
    stock_nuevo     INTEGER NOT NULL,
    diferencia      INTEGER NOT NULL,
    created_at      TEXT DEFAULT CURRENT_TIMESTAMP
);
