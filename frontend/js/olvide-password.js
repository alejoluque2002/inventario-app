// Solicitud del enlace de recuperación de contraseña

const formularioOlvido = document.getElementById("olvidoForm");
const botonOlvido = formularioOlvido.querySelector("button[type='submit']");
const cajaAviso = document.getElementById("avisoRecuperar");
const cajaErrorOlvido = document.getElementById("errorRecuperar");

formularioOlvido.addEventListener("submit", async (e) => {

    e.preventDefault();
    cajaErrorOlvido.hidden = true;
    cajaAviso.hidden = true;

    const email = document.getElementById("email").value.trim();

    botonOlvido.disabled = true;

    try {

        const response = await apiFetch(`${BASE_URL}/backend/auth/forgot_password.php`, {
            method: "POST",
            headers: { "Content-Type": "application/json" },
            body: JSON.stringify({ email })
        });

        const resultado = await response.json();

        if (resultado.success) {
            // Se oculta el formulario para no reenviar la solicitud
            formularioOlvido.hidden = true;
            document.getElementById("textoAyuda").hidden = true;
            cajaAviso.textContent = resultado.message;
            cajaAviso.hidden = false;
            return;
        }

        cajaErrorOlvido.textContent = resultado.message || "No se pudo enviar la solicitud.";
        cajaErrorOlvido.hidden = false;

    } catch (err) {
        console.error("Error al solicitar la recuperación:", err);
        cajaErrorOlvido.textContent = "No se pudo conectar con el servidor. Inténtalo de nuevo.";
        cajaErrorOlvido.hidden = false;
    }

    botonOlvido.disabled = false;
});
