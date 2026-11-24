/* ==========================================================
   LOGIN.JS - Lógica de la pantalla de inicio de sesión
   Archivo HTML: iniciosesion.html
   Archivo PHP: login.php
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

const pantallaCarga = document.getElementById("pantalla-carga");

// true = se está registrando, false = está iniciando sesión, variable solo para saber que mostrar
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

async function enviarDatos(url, formData) {
    try {
        const respuesta = await fetch(url, {
            method: 'POST',
            body: formData
        });

        const resultado = await respuesta.json();
        return resultado;

    } catch (error) {
        console.error('Error en la red:', error);
        return { success: false, message: 'Error de conexión con el servidor' };
    }
}

botonCambiar.addEventListener('click', cambiarModo);

formulario.addEventListener('submit', async function (evento) {
    evento.preventDefault(); 
    ocultarError();

    const error = revisarDatos();
    if (error !== '') {
        mostrarError(error);
        return;
    }

    const formData = new FormData(formulario); 

    formData.append('accion', enRegistro ? 'registro' : 'login'); // Se añade accion para PHP

    const resultado = await enviarDatos('backend/login.php', formData);

    if (enRegistro) {
        if (resultado.success){
            alert('¡Cuenta creada con éxito! Ahora puedes iniciar sesión');
            formulario.reset();
            cambiarModo();
        } else
            mostrarError(resultado.message);
    } else {
        if (resultado.success){
            mostrarPantallaCarga();
            setTimeout(()=> {
                window.location.replace("tikrayprinc.html");
            }, 367);
        }else
            mostrarError(resultado.message);
    }
});

function ocultarPantallaCarga(){
    if (pantallaCarga)
        pantallaCarga.classList.add("oculto");
}

function mostrarPantallaCarga(){
    if (pantallaCarga)
        pantallaCarga.classList.remove("oculto");
}

async function verifSesionActiva(){
    const espera = new Promise(resolve => setTimeout(resolve, 670)); //espera de la pantalla de carga
    
    try{
        const [respuesta] = await Promise.all([
            fetch("backend/estado_sesion.php"), espera]);
        if (!respuesta.ok){
            ocultarPantallaCarga();
            return;
        }    

        const datos = await respuesta.json();
        if (datos.success && datos.autenticado){
            window.location.replace("tikrayprinc.html");
            return;
        }
    }catch (error){
        await espera;
        console.error("No se pudo verificar la sesión: ",error);
    }

    ocultarPantallaCarga();
}

verifSesionActiva();