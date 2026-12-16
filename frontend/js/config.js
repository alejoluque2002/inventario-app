// Configuración compartida del frontend (se carga antes que el resto de scripts)

// Mismo origen que la página (http o https, y el dominio que se esté usando).
// El backend siempre está en el mismo servidor que el frontend.
const BASE_URL = window.location.origin;

/**
 * fetch con las opciones comunes de la app:
 *  - envía la cookie de sesión
 *  - añade X-Requested-With, que el backend exige en las peticiones que
 *    modifican datos (defensa CSRF)
 *  - si el servidor avisa de que la sesión ha caducado, vuelve al login
 *    con un aviso
 */
function apiFetch(url, options = {}) {

    const headers = Object.assign(
        { "X-Requested-With": "XMLHttpRequest" },
        options.headers || {}
    );

    return fetch(url, Object.assign({}, options, {
        headers,
        credentials: "include"
    })).then((respuesta) => {

        if (respuesta.status === 401
            && respuesta.headers.get("X-Sesion-Caducada") === "1"
            && !window.location.pathname.endsWith("login.html")) {

            try {
                sessionStorage.setItem(
                    "avisoLogin",
                    "Tu sesión ha caducado por inactividad. Inicia sesión de nuevo."
                );
            } catch (e) { /* sin almacenamiento: se vuelve al login sin aviso */ }

            window.location.href = "login.html";
        }

        return respuesta;
    });
}
