# API REST - Gestor de Inventario

API pública para consultar y gestionar el inventario desde sistemas externos.

## Autenticación

Todas las peticiones requieren una API key. Se puede enviar de dos formas:

Header recomendado:
X-API-Key: tu_api_key

Query parameter (compatibilidad; desaconsejado porque las URLs acaban en logs):
?api_key=tu_api_key

## Obtener una API key

Las claves se crean desde SQL (ver README principal) y se listan en la sección "API Keys" de la aplicación (solo admin).
Cada clave tiene permisos `lectura` o `escritura`.

## Base URL

http://inventario.local/backend/api/public/

## Endpoints

GET /productos.php — Obtener todos los productos
GET /productos.php?id=1 — Obtener un producto por ID
POST /productos.php — Crear un producto (escritura)
PUT /productos.php?id=1 — Actualizar un producto (escritura)
DELETE /productos.php?id=1 — Eliminar un producto (escritura)

El campo `categoria` es el nombre de la categoría, tanto al leer como al escribir. Si al crear o actualizar un producto se envía un nombre que no existe, la categoría se crea.

## Códigos de respuesta

| Código | Significado |
|--------|-------------|
| 200 | OK |
| 201 | Creado correctamente |
| 400 | Datos inválidos (el campo `error` indica el motivo) |
| 401 | API key requerida o inválida |
| 403 | Sin permisos de escritura |
| 404 | Producto no encontrado |
| 405 | Método no permitido |
| 409 | Conflicto (p. ej. código de barras duplicado) |