/* ==========================================================
   LOGIN.JS - Lógica de la pantalla de inicio de sesión
   Archivo HTML: iniciosesion.html

   (Todavía no hay base de datos: CUALQUIER DATO VÁLIDO ENTRA SIN VERIFICAR)
   ========================================================== */

const formulario = document.getElementById('formulario');
const subtitulo = document.getElementById('subtitulo');
const campoCorreo = document.getElementById('campo-correo');
const campoVerifContrasena = document.getElementById('campo-verif-contrasena');
const ayuda = document.getElementById('ayuda');
const mensaje = document.getElementById('mensaje');

const usuario = document.getElementById('usuario');
const correo = document.getElementById('correo');
const contrasena = document.getElementById('contrasena');
const verifContrasena = document.getElementById('verifContrasena');

const botonEntrar = document.getElementById('boton-entrar');
const botonCambiar = document.getElementById('boton-cambiar');

// true = se está registrando, false = está iniciando sesión
let enRegistro = false;


// Mensajes de error
function mostrarError(texto) {
    mensaje.textContent = texto;
    mensaje.classList.remove('oculto');
}

function ocultarError() {
    mensaje.textContent = '';
    mensaje.classList.add('oculto');
}


// Cambiar entre iniciar sesión y registrarse
function cambiarModo() {
    enRegistro = !enRegistro;
    ocultarError();

    // Mostrar u ocultar lo que solo se usa al registrarse
    campoCorreo.classList.toggle('oculto', !enRegistro);
    campoVerifContrasena.classList.toggle('oculto', !enRegistro);
    ayuda.classList.toggle('oculto', !enRegistro);

    // Cambiar textos
    if (enRegistro) {
        subtitulo.textContent = 'Crea tu cuenta';
        botonEntrar.textContent = 'Crear cuenta';
        botonCambiar.textContent = 'Ya tengo cuenta';
    } else {
        subtitulo.textContent = 'Inicia sesión o Regístrate';
        botonEntrar.textContent = 'Iniciar sesión';
        botonCambiar.textContent = 'Registrarse';
    }
}


// Revisar datos
function revisarDatos() {
    const textoUsuario = usuario.value.trim();
    const textoCorreo = correo.value.trim();
    const textoContrasena = contrasena.value;
    const textoVerifContrasena = verifContrasena.value;

    if (textoUsuario === '' || textoContrasena === '') {
        return 'Completa el usuario y la contraseña.';
    }

    // Estas reglas solo aplican al registrarse
    if (enRegistro) {
        if (textoUsuario.length < 3) {
            return 'El usuario debe tener al menos 3 caracteres.';
        }

        const formatoCorreo = /^[^\s@]+@[^\s@]+\.[^\s@]+$/; //formato a cumplir de correo electrónico
        if (!formatoCorreo.test(textoCorreo)) {
            return 'Escribe un correo válido.';
        }

        if (textoContrasena.length <= 6) {
            return 'La contraseña debe tener más de 6 caracteres.';
        }

        if (textoContrasena !== textoVerifContrasena) {
            return 'Las contraseñas no coinciden.';
        }
    }

    return '';
}

async function enviarDatos(formData) {
    try {
        const respuesta = await fetch('phpRedSocial/login.php', {
            method: 'POST',
            body: formData
        });

        const resultado = await respuesta.json();
        return resultado;

    } catch (error) {
        console.error('Error en la red:', error);
        return { success: false, message: 'Error de conexión con el servidor.' };
    }
}

botonCambiar.addEventListener('click', cambiarModo);

formulario.addEventListener('submit', async function (evento) {
    evento.preventDefault(); // evita que se recargue la página
    ocultarError();

    const error = revisarDatos();
    if (error !== '') {
        mostrarError(error);
        return;
    }

    const formData = new FormData(formulario); //Empaqueta datos del formulario

    if (enRegistro) {
        const resultado = await enviarDatos('phpRedSocial/login.php', formData);//cambiar según el archivo PHP
        
        if (resultado.success){
            alert('¡Cuenta creada con éxito! Ahora puedes iniciar sesión');
            formulario.reset();
            cambiarModo();
        }else
            mostrarError(resultado.message);
        
    }else{
        const resultado = await enviarDatos('backend/login_action.php', formData);
        if (resultado.success) 
            window.location.href = 'tikrayprinc.html'; // entra a la página principal
        else
            mostrarError(resultado.message);
    }
});