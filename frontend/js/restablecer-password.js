// Pantalla donde se elige la contraseña nueva a partir del enlace del email.
// El token viaja en el fragmento de la URL (#token=...), que no se envía al servidor.

const formularioRestablecer = document.getElementById("restablecerForm");
const botonRestablecer = formularioRestablecer.querySelector("button[type='submit']");
const cajaErrorRestablecer = document.getElementById("errorRestablecer");

function mostrarError(texto) {
    cajaErrorRestablecer.textContent = texto;
    cajaErrorRestablecer.hidden = false;
}

function enlaceNuevo() {
    return 'Solicita un <a href="olvide-password.html">enlace nuevo</a> o <a href="login.html">vuelve a iniciar sesión</a>.';
}

// Se lee el token y se quita de la barra de direcciones y del historial
const coincidencia = window.location.hash.match(/token=([a-f0-9]{64})/);
const token = coincidencia ? coincidencia[1] : null;

if (window.location.hash) {
    history.replaceState(null, "", window.location.pathname);
}

if (!token) {
    formularioRestablecer.hidden = true;
    document.getElementById("pieRestablecer").innerHTML = enlaceNuevo();
    mostrarError("El enlace no es válido o está incompleto.");
}

formularioRestablecer.addEventListener("submit", async (e) => {

    e.preventDefault();
    cajaErrorRestablecer.hidden = true;

    const nueva     = document.getElementById("passwordNuevo").value;
    const confirmar = document.getElementById("passwordConfirmar").value;

    if (nueva !== confirmar) {
        mostrarError("Las contraseñas no coinciden.");
        return;
    }

    if (nueva.length < 8 || nueva.length > 72) {
        mostrarError("La contraseña debe tener entre 8 y 72 caracteres.");
        return;
    }

    botonRestablecer.disabled = true;

    try {

        const response = await apiFetch(`${BASE_URL}/backend/auth/reset_password.php`, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ token, password_nuevo: nueva })
        });

        const resultado = await response.json();

        if (resultado.success) {
            try {
                sessionStorage.setItem("avisoLogin", "Contraseña actualizada. Inicia sesión con la nueva.");
            } catch (err) { /* sin almacenamiento: no hay aviso */ }

            window.location.replace("login.html");
            return;
        }

        mostrarError(resultado.message || "No se pudo cambiar la contraseña.");

        if (response.status === 400 && /enlace/i.test(resultado.message || "")) {
            formularioRestablecer.hidden = true;
            document.getElementById("pieRestablecer").innerHTML = enlaceNuevo();
            return;
        }

    } catch (err) {
        console.error("Error al restablecer la contraseña:", err);
        mostrarError("No se pudo conectar con el servidor. Inténtalo de nuevo.");
    }

    botonRestablecer.disabled = false;
});
