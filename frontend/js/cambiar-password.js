// Pantalla de cambio obligatorio de contraseña (tras un alta o un restablecimiento)

const formularioCambio = document.getElementById("cambioForm");
const botonCambio = formularioCambio.querySelector("button[type='submit']");
const cajaError = document.getElementById("errorCambio");

function mostrarError(texto) {
    cajaError.textContent = texto;
    cajaError.hidden = false;
}

// Solo tiene sentido con sesión iniciada y una contraseña temporal pendiente
async function comprobarSesion() {

    try {
        const response = await apiFetch(`${BASE_URL}/backend/auth/check_auth.php`);
        const data = await response.json();

        if (!response.ok || !data.authenticated) {
            window.location.href = "login.html";
            return;
        }

        if (!data.usuario.debe_cambiar_password) {
            window.location.href = "index.html";
        }

    } catch (err) {
        window.location.href = "login.html";
    }
}

formularioCambio.addEventListener("submit", async (e) => {

    e.preventDefault();
    cajaError.hidden = true;

    const actual    = document.getElementById("passwordActual").value;
    const nueva     = document.getElementById("passwordNuevo").value;
    const confirmar = document.getElementById("passwordConfirmar").value;

    if (nueva !== confirmar) {
        mostrarError("Las contraseñas nuevas no coinciden.");
        return;
    }

    if (nueva.length < 8 || nueva.length > 72) {
        mostrarError("La nueva contraseña debe tener entre 8 y 72 caracteres.");
        return;
    }

    if (nueva === actual) {
        mostrarError("La nueva contraseña debe ser distinta de la temporal.");
        return;
    }

    botonCambio.disabled = true;

    try {

        const response = await apiFetch(`${BASE_URL}/backend/auth/change_password.php`, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ password_actual: actual, password_nuevo: nueva })
        });

        const resultado = await response.json();

        if (resultado.success) {
            window.location.replace(`${BASE_URL}/frontend/index.html`);
            return;
        }

        mostrarError(resultado.message || "No se pudo cambiar la contraseña.");

    } catch (err) {
        console.error("Error al cambiar la contraseña:", err);
        mostrarError("No se pudo conectar con el servidor. Inténtalo de nuevo.");
    }

    botonCambio.disabled = false;
});

document.getElementById("cerrarSesionBtn").addEventListener("click", async () => {

    try {
        await apiFetch(`${BASE_URL}/backend/auth/logout.php`, { method: "POST" });
    } catch (err) {
        console.error("Error al cerrar sesión:", err);
    }

    window.location.href = "login.html";
});

comprobarSesion();
