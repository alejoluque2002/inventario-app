# Gestor de Inventario

Aplicación web de gestión de inventario desarrollada con PHP, MySQL y JavaScript vanilla. Proyecto de portfolio desarrollado tras finalizar el Grado Superior de Desarrollo de Aplicaciones Web (DAW).

## Capturas

**Dashboard**

![Dashboard](docs/Capturas/dashboard.png)

**Gestión de productos**

![Productos](docs/Capturas/productos.png)

**Inicio de sesión**

![Login](docs/Capturas/login.png)

**Gestión de usuarios**

![Usuarios](docs/Capturas/usuarios.png)

**Registro de actividad**

![Actividad](docs/Capturas/actividad.png)

**API Keys**

![API Keys](docs/Capturas/apikeys.png)

**Lector de código de barras**

![Scanner](docs/Capturas/scanner.png)

---

## Características

- Autenticación con sesiones PHP (login / logout)
- Roles de usuario — Admin y Empleado con permisos diferenciados en frontend y backend
- CRUD completo de productos con stock mínimo configurable por producto
- Alertas automáticas por email cuando el stock baja del mínimo (PHPMailer + Gmail SMTP)
- Dashboard con métricas en tiempo real (total productos, stock total, valor de inventario, productos sin stock)
- Indicadores visuales de stock (Agotado / Stock bajo / Disponible) basados en el stock mínimo de cada producto
- Gráficas de productos y valor por categoría (Chart.js)
- Buscador en tiempo real
- Filtros por categoría dinámicos
- Gestión de categorías (renombrar y eliminar las que no se usan, solo admin)
- Ordenación por columnas
- Paginación
- Lector de código de barras integrado con ajuste de stock, disponible para admin y empleado (QuaggaJS — requiere HTTPS o localhost)
- API REST pública con autenticación por API key (permisos de lectura, escritura y completo)
- Gestión de API keys desde la app (solo administrador): crear, revocar, reactivar y eliminar, con permisos por niveles, caducidad opcional, límite de peticiones por minuto y fecha de último uso
- Registro de actividad — logs de creación, edición y eliminación con usuario y fecha
- Historial de movimientos de stock — cada alta, entrada, salida y baja con usuario, origen (web, scanner o API) y valores antes y después (solo administrador)
- Gestión de usuarios desde la aplicación (solo administrador): alta, edición de nombre, email y rol, y restablecimiento de contraseña con una temporal que se muestra una sola vez, que el usuario debe cambiar en su primer acceso
- Cambio de contraseña
- Recuperación de contraseña por email: enlace de un solo uso que caduca a los 30 minutos (solo se guarda su hash); avisa si el email no existe y si el correo no se pudo enviar, con límite de solicitudes
- Exportación a Excel y PDF
- Tema claro y oscuro (oscuro por defecto)
- Diseño responsive con barra de navegación superior

---

## Tecnologías

**Frontend**
- HTML5, CSS3, JavaScript ES6+
- Bootstrap 5.3
- Chart.js
- SweetAlert2
- QuaggaJS

**Backend**
- PHP 8
- PDO
- Sesiones PHP
- PHPMailer

**Base de datos**
- MySQL / MariaDB

---

## Requisitos

- XAMPP con Apache y MySQL
- PHP 8 o superior

---

## Instalación

**1. Clonar el repositorio**

```bash
git clone https://github.com/alejoluque2002/inventario-app.git
```

**2. Mover a htdocs**

Copia la carpeta `inventario-app` dentro de `C:\xampp\htdocs\`.

**3. Crear la base de datos**

Abre phpMyAdmin e importa el script (crea la base de datos `inventario_db` y las tablas):

```
database/schema.sql
```

> ¿Ya tenías una instalación anterior? No ejecutes `schema.sql`: haz una copia de seguridad y aplica en orden las migraciones de `database/migrations/` (`001_endurecer_esquema.sql`, `002_movimientos_stock.sql`, `003_api_keys_hash.sql`, `004_api_keys_mejoras.sql`, `005_cambio_password_obligatorio.sql`, `006_recuperar_password.sql`, `007_categorias.sql`).

**4. Configurar el entorno (`.env`)**

Copia `.env.example` como `.env` en la raíz del proyecto y rellena tus valores:

```
DB_HOST=localhost
DB_NAME=inventario_db
DB_USER=inventario_user
DB_PASS=una_contraseña_larga

MAIL_USER=tu_cuenta@gmail.com
MAIL_PASS=contraseña_de_aplicación
ALERT_EMAIL=quien_recibe_las_alertas@ejemplo.com
```

- Crea un usuario de MySQL con permisos solo sobre `inventario_db` (no uses `root`):
  ```sql
  CREATE USER 'inventario_user'@'localhost' IDENTIFIED BY 'una_contraseña_larga';
  GRANT SELECT, INSERT, UPDATE, DELETE ON inventario_db.* TO 'inventario_user'@'localhost';
  ```
- Si no existe `.env`, la app usa `root` sin contraseña (solo válido para desarrollo local).
- `APP_URL` (p. ej. `http://inventario.local`, sin barra final) es la dirección pública de la app: se usa para construir el enlace del email de recuperación de contraseña, que además necesita `MAIL_USER`/`MAIL_PASS`.
- Para el email genera una contraseña de aplicación en https://myaccount.google.com/apppasswords. Si `MAIL_USER`/`MAIL_PASS` están vacíos, las alertas por email se desactivan.
- La cuenta que envía los correos debe permitir usuario y contraseña de aplicación por SMTP: Gmail sí (`MAIL_HOST=smtp.gmail.com`, `MAIL_PORT=587`); Hotmail/Outlook.com no, porque Microsoft ha desactivado el acceso básico (`535 5.7.139 basic authentication is disabled`) y exige OAuth2. Quien recibe las alertas (`ALERT_EMAIL`) puede ser de cualquier proveedor.
- Para comprobar el envío de correo (conexión, respuestas del servidor y correo de prueba): `C:\xampp\php\php.exe scripts\probar-correo.php`.
- `.env` está en `.gitignore`. **Nunca lo subas al repositorio.**

**5. Crear el primer administrador**

Desde la terminal, en la carpeta del proyecto (en XAMPP: `C:\xampp\php\php.exe`):

```bash
php database/crear_admin.php "Tu Nombre" tu@email.com
```

Te pedirá la contraseña (8-72 caracteres). No hay usuarios ni contraseñas por defecto.

**6. Configurar virtual host**

Añade en `C:\xampp\apache\conf\extra\httpd-vhosts.conf`:

```apache
<VirtualHost *:80>
    DocumentRoot "C:/xampp/htdocs/inventario-app"
    ServerName inventario.local

    <Directory "C:/xampp/htdocs/inventario-app">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

`AllowOverride All` es necesario para que se apliquen los `.htaccess` que protegen `.env`, `.git` y las carpetas internas del backend.

Añade en `C:\Windows\System32\drivers\etc\hosts`:

```
127.0.0.1 inventario.local
```

**7. Acceder a la aplicación**

```
http://inventario.local/frontend/login.html
```

**8. Activar HTTPS en local (recomendado)**

El lector de código de barras necesita HTTPS (la cámara solo se permite en `localhost` o bajo HTTPS), así que con `inventario.local` hay que activarlo. Con `mkcert` se crea un certificado de confianza solo para tu equipo:

```powershell
winget install FiloSottile.mkcert
# cierra y abre PowerShell para que reconozca el comando
mkcert -install
New-Item -ItemType Directory C:\xampp\apache\conf\ssl.local
cd C:\xampp\apache\conf\ssl.local
mkcert -cert-file inventario.local.pem -key-file inventario.local-key.pem inventario.local localhost 127.0.0.1 ::1
```

Añade **al final** de `C:\xampp\apache\conf\extra\httpd-ssl.conf`, después del último `</VirtualHost>` (así `https://localhost` sigue sirviendo el panel de XAMPP):

```apache
<VirtualHost *:443>
    ServerName inventario.local
    DocumentRoot "C:/xampp/htdocs/inventario-app"
    SSLEngine on
    SSLCertificateFile "C:/xampp/apache/conf/ssl.local/inventario.local.pem"
    SSLCertificateKeyFile "C:/xampp/apache/conf/ssl.local/inventario.local-key.pem"
    <Directory "C:/xampp/htdocs/inventario-app">
        Options -Indexes +FollowSymLinks
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Comprueba la configuración (`C:\xampp\apache\bin\httpd.exe -t` debe decir `Syntax OK`), reinicia Apache y abre `https://inventario.local/frontend/login.html`.

- Para forzar HTTPS, sustituye el virtual host del puerto 80 de `inventario.local` por una redirección: `Redirect 307 / https://inventario.local/` (307 conserva el método de la petición; al desplegar se cambia a 308). Esto se hace en la configuración de Apache y no en el `.htaccess`, para que el proyecto siga funcionando en instalaciones sin HTTPS.
- Cambia `APP_URL` del `.env` a `https://inventario.local` para que el enlace del correo de recuperación use HTTPS.
- El certificado y su clave quedan en la carpeta de Apache: **no los subas al repositorio**. La clave de la autoridad de `mkcert` (`mkcert -CAROOT`) es privada y no se comparte.
- Bajo HTTPS la aplicación envía la cabecera HSTS (`Strict-Transport-Security`) y activa la cookie de sesión `Secure`. En el `.htaccess` está con `max-age=300` (5 minutos) para probar sin riesgo; en producción se sube a un año.

---

## API REST

La aplicación incluye una API pública accesible sin sesión, autenticada mediante API key.

**Base URL:**
```
http://inventario.local/backend/api/public/
```

**Autenticación por header:**
```
X-API-Key: tu_api_key
```

**O por query parameter:**
```
?api_key=tu_api_key
```

**Crear una API key:** desde la app, en la sección **API Keys** (solo administrador) con el botón "Nueva API key". La clave completa se muestra **una sola vez**; en la base de datos solo se guarda su hash SHA-256 y un prefijo para identificarla. Si se pierde, se revoca y se crea otra.

**Permisos** (cada nivel incluye los anteriores): `lectura` (GET), `escritura` (GET, POST y PUT) y `completo` (además, DELETE). Una clave puede tener fecha de caducidad (vale hasta el final de ese día) y un límite de peticiones por minuto (por defecto 60); al superarlo la API responde `429` con la cabecera `Retry-After`. Usa siempre la cabecera `X-API-Key`; el parámetro `?api_key=` se mantiene por compatibilidad, pero las URLs acaban en logs. Las escrituras hechas con API key quedan registradas en el registro de actividad.

**Endpoints disponibles:**

| Método | Endpoint | Descripción | Permiso mínimo |
|--------|----------|-------------|----------------|
| GET | /productos.php | Listar todos los productos | Lectura |
| GET | /productos.php?id=1 | Obtener producto por ID | Lectura |
| POST | /productos.php | Crear producto | Escritura |
| PUT | /productos.php?id=1 | Actualizar producto | Escritura |
| DELETE | /productos.php?id=1 | Eliminar producto | Completo |

---

## Estructura del proyecto

```
inventario-app/
├── frontend/
│   ├── index.html
│   ├── login.html
│   ├── cambiar-password.html
│   ├── olvide-password.html
│   ├── restablecer-password.html
│   ├── favicon.svg
│   ├── legal/
│   ├── vendor/
│   ├── css/
│   │   ├── style.css
│   │   └── legal.css
│   └── js/
│       ├── config.js
│       ├── auth.js
│       ├── login.js
│       ├── cambiar-password.js
│       ├── olvide-password.js
│       ├── restablecer-password.js
│       ├── logout.js
│       ├── tema.js
│       ├── ui.js
│       ├── productos.js
│       ├── usuarios.js
│       ├── logs.js
│       ├── scanner.js
│       ├── apikeys.js
│       └── eventos.js
├── backend/
│   ├── api/
│   │   ├── public/
│   │   │   ├── productos.php
│   │   │   └── README.md
│   │   ├── productos.php
│   │   ├── usuarios.php
│   │   ├── logs.php
│   │   ├── movimientos.php
│   │   └── apikeys.php
│   ├── auth/
│   │   ├── login.php
│   │   ├── logout.php
│   │   ├── register.php
│   │   ├── check_auth.php
│   │   ├── protect.php
│   │   ├── session.php
│   │   ├── rate_limit.php
│   │   ├── rate_limit_api.php
│   │   ├── rate_limit_recuperacion.php
│   │   ├── api_auth.php
│   │   ├── change_password.php
│   │   ├── forgot_password.php
│   │   └── reset_password.php
│   ├── config/
│   │   ├── bootstrap.php
│   │   └── database.php
│   ├── models/
│   │   ├── producto.php
│   │   ├── categoria.php
│   │   ├── log.php
│   │   └── movimiento.php
│   ├── services/
│   │   ├── alertas.php
│   │   └── mailer.php
│   └── libs/
│       └── PHPMailer/
├── database/
│   ├── schema.sql
│   ├── crear_admin.php
│   └── migrations/
├── tests/
│   ├── Api/
│   ├── Support/
│   └── schema_sqlite.sql
├── scripts/
│   ├── backup-db.ps1
│   ├── programar-backup.ps1
│   └── probar-correo.php
├── composer.json
├── phpunit.xml.dist
├── .env.example
└── .htaccess
```

---

## Librerías de terceros

El frontend no carga nada de CDN: todas las librerías están en `frontend/vendor/`.

| Librería | Versión | Licencia | Uso |
|---|---|---|---|
| Bootstrap | 5.3.8 | MIT | Interfaz |
| Chart.js | 4.4.7 | MIT | Gráficos |
| SweetAlert2 | 11.26.25 | MIT | Diálogos |
| SheetJS (xlsx) | 0.18.5 | Apache-2.0 | Exportar a Excel |
| jsPDF | 2.5.1 | MIT | Exportar a PDF |
| QuaggaJS | 0.12.1 | MIT | Escáner de códigos de barras |
| Tabler Icons (webfont) | 3.51.0 | MIT | Iconos |
| IBM Plex Sans (webfont) | 5.1.1 | SIL OFL 1.1 | Tipografía |

Para actualizar una librería: descarga la nueva versión, compara su hash sha384 con el del CDN oficial, sustituye el archivo en `frontend/vendor/` y prueba la aplicación.

---

## Copias de seguridad

El script `scripts/backup-db.ps1` vuelca la base de datos con `mysqldump`, la comprime (`.sql.gz`), la guarda **fuera del proyecto** (`%USERPROFILE%\Backups\inventario`) y borra las copias de más de 14 días. La contraseña no se pasa por la línea de comandos y cada ejecución queda anotada en `backup.log`.

Programar una copia diaria (2:00 por defecto; si el equipo está apagado, se hace al encenderlo):

```powershell
powershell -ExecutionPolicy Bypass -File scripts\programar-backup.ps1
# otra hora:   ... -Hora 03:30
# quitar tarea: ... -Quitar
```

Ejecutarla a mano: `powershell -ExecutionPolicy Bypass -File scripts\backup-db.ps1` (opciones `-Destino` y `-DiasRetencion`).

- Usa las credenciales de `.env`. Opcionalmente puedes definir `BACKUP_DB_USER` y `BACKUP_DB_PASS` para usar un usuario solo de copias (`SELECT, SHOW VIEW, TRIGGER, LOCK TABLES`), ya que el usuario de la app no necesita esos permisos.
- Las copias contienen datos de usuarios (hashes de contraseñas incluidos): no las subas al repositorio ni las compartas.
- Una copia que nunca se ha restaurado no está probada: restáurala de vez en cuando en una base de datos de prueba.

Restaurar (descomprime el `.gz` con 7-Zip y ejecuta, ajustando rutas y usuario):

```powershell
cmd /c "C:\xampp\mysql\bin\mysql.exe -u root -p inventario_prueba < C:\ruta\inventario_db_2026-01-01_020000.sql"
```

---
## Pruebas automáticas

Hay tests de PHPUnit (`tests/`) que arrancan la aplicación real con el servidor integrado de PHP y la prueban por HTTP: login (credenciales, bloqueo por intentos, CSRF), control de acceso por rol, cambio de contraseña obligatorio y recuperación de contraseña por email (token de un solo uso, caducidad, límites de solicitudes).

```powershell
composer install
composer test
```

- Usan una base de datos SQLite temporal y un `.env` propio: **nunca tocan `inventario_db` ni tus credenciales**. Los correos se guardan en un fichero en lugar de enviarse.
- Requieren PHP 8.2 o superior con las extensiones `curl`, `pdo_sqlite`, `mbstring`, `dom` y `xml` (en XAMPP vienen activadas).
- Para ello el backend admite tres variables que solo se definen en los tests: `INVENTARIO_ENV_FILE` (otro `.env`), `DB_DSN` (otra base de datos) y `MAIL_ARCHIVO_PRUEBAS` (buzón en fichero). En uso normal no existen.
- GitHub Actions ejecuta los tests en cada pull request y en cada push a `main`.

---

## Seguridad

**Implementado**

- Consultas preparadas (PDO) en todo el backend y validación de tipos, rangos y longitudes de los datos
- Escapado de HTML en el frontend (XSS) y en los emails de alerta
- Contraseñas con `password_hash()` (bcrypt), longitud 8-72 y verificación en tiempo constante frente a usuarios inexistentes
- Sesiones: cookie `HttpOnly` + `SameSite=Lax` (+ `Secure` bajo HTTPS), `session_regenerate_id()` al iniciar sesión y al cambiar la contraseña, logout que destruye la cookie, y caducidad de sesión por inactividad (30 min) y por duración máxima (12 h), configurables en .env
- Protección CSRF: las peticiones que modifican datos exigen la cabecera `X-Requested-With` (además de `SameSite`)
- Límite de intentos de login: 5 fallos por email+IP => bloqueo de 15 minutos
- Recuperación de contraseña: token aleatorio de 256 bits enviado solo por email, guardado como hash SHA-256, de un solo uso y con caducidad de 30 minutos; viaja en el fragmento de la URL (no llega al servidor ni al Referer); límite por IP y por email (también frena que se averigüe qué emails existen); aviso por email cuando la contraseña cambia
- Control de acceso por rol en el backend (no solo en la interfaz)
- Credenciales (BD y SMTP) fuera del código, en `.env` (ignorado por git)
- Errores internos registrados en el log del servidor; el cliente solo recibe un mensaje genérico
- `.htaccess` que bloquea el acceso web a `.env`, `.git` y a `config/`, `models/`, `services/` y `libs/`
- Registro de actividad también para las escrituras hechas con API key
- Historial de movimientos de stock (quién, cuándo, origen y valores antes y después), también para los cambios hechos con API key
- API keys guardadas solo como hash SHA-256, mostradas una vez al crearlas y revocables desde la app
- Librerías del frontend alojadas en el propio proyecto (`frontend/vendor/`, versiones fijas y verificadas por hash): sin dependencias de CDN ni envío de datos a terceros
- Content-Security-Policy estricta (`default-src 'self'`, sin dominios externos): sin scripts en línea (`onclick` sustituidos por `data-accion` y un manejador central); `style-src` permite estilos en línea por Chart.js y SweetAlert2
- API keys con permisos por niveles, caducidad opcional, límite de peticiones por minuto (`429`) y registro del último uso
- Cabecera HSTS (`Strict-Transport-Security`), enviada solo en conexiones HTTPS, y cookie de sesión `Secure` bajo HTTPS

**Limitaciones conocidas / siguiente paso**

- El límite de peticiones por API key usa ficheros temporales del servidor: vale para un solo servidor; con varios haría falta un almacén compartido
- HTTPS es obligatorio en cualquier entorno que no sea local (en local, ver el paso 8 de la instalación). Al desplegar: redirigir HTTP a HTTPS en el servidor, subir `max-age` de HSTS a un año y valorar `includeSubDomains` solo si todos los subdominios usan HTTPS


---

## Autor

Alejandro Luque Núñez
Técnico Superior en Desarrollo de Aplicaciones Web
[github.com/alejoluque2002](https://github.com/alejoluque2002)