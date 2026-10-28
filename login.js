/* ==========================================================
   LOGIN.JS - Lógica de la pantalla de inicio de sesión
   Archivo HTML: iniciosesion.html

   Qué hace:
   1. Cambia entre "iniciar sesión" y "registrarse".
   2. Revisa que los datos estén bien escritos.
   3. Si todo está bien, entra a la página principal.
   (Todavía no hay base de datos: cualquier dato válido entra.)
   ========================================================== */

// ---------- Elementos de la página ----------
const formulario = document.getElementById('formulario');
const subtitulo = document.getElementById('subtitulo');
const campoCorreo = document.getElementById('campo-correo');
const ayuda = document.getElementById('ayuda');
const mensaje = document.getElementById('mensaje');

const usuario = document.getElementById('usuario');
const correo = document.getElementById('correo');
const contrasena = document.getElementById('contrasena');

const botonEntrar = document.getElementById('boton-entrar');
const botonCambiar = document.getElementById('boton-cambiar');

// true = se está registrando, false = está iniciando sesión
let enRegistro = false;


// ---------- Mensajes de error ----------
function mostrarError(texto) {
    mensaje.textContent = texto;
    mensaje.classList.remove('oculto');
}

function ocultarError() {
    mensaje.textContent = '';
    mensaje.classList.add('oculto');
}


// ---------- Cambiar entre iniciar sesión y registrarse ----------
function cambiarModo() {
    enRegistro = !enRegistro;
    ocultarError();

    // Mostrar u ocultar lo que solo se usa al registrarse
    campoCorreo.classList.toggle('oculto', !enRegistro);
    ayuda.classList.toggle('oculto', !enRegistro);

    // Cambiar los textos
    if (enRegistro) {
        subtitulo.textContent = 'Crea tu cuenta';
        botonEntrar.textContent = 'crear cuenta';
        botonCambiar.textContent = 'ya tengo cuenta';
    } else {
        subtitulo.textContent = 'Inicia sesión o regístrate';
        botonEntrar.textContent = 'iniciar sesión';
        botonCambiar.textContent = 'registrarse';
    }
}


// ---------- Revisar los datos ----------
// Devuelve el texto del error, o '' si todo está bien
function revisarDatos() {
    const textoUsuario = usuario.value.trim();
    const textoCorreo = correo.value.trim();
    const textoContrasena = contrasena.value;

    if (textoUsuario === '' || textoContrasena === '') {
        return 'Completa el usuario y la contraseña.';
    }

    // Estas reglas solo aplican al registrarse
    if (enRegistro) {
        if (textoUsuario.length < 3) {
            return 'El usuario debe tener al menos 3 caracteres.';
        }

        const formatoCorreo = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!formatoCorreo.test(textoCorreo)) {
            return 'Escribe un correo válido.';
        }

        if (textoContrasena.length <= 6) {
            return 'La contraseña debe tener más de 6 caracteres.';
        }
    }

    return '';
}


// ---------- Eventos ----------
botonCambiar.addEventListener('click', cambiarModo);

formulario.addEventListener('submit', function (evento) {
    evento.preventDefault(); // evita que se recargue la página
    ocultarError();

    const error = revisarDatos();
    if (error !== '') {
        mostrarError(error);
        return;
    }

    if (enRegistro) {
        alert('¡Cuenta creada! Ahora inicia sesión.');
        cambiarModo(); // regresa a iniciar sesión
    } else {
        window.location.href = 'tikrayprinc.html'; // entra a la página principal
    }
});
