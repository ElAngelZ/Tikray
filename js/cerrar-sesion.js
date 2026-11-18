/* ==========================================================
   CERRAR-SESION.JS - Botón "Cerrar sesión" con aviso
   Se usa en las páginas que tienen el menú: inicio, explorar,
   notificaciones y perfil (NO en el login).

   Qué hace:
   1. Al presionar "Cerrar sesión" aparece un aviso que pregunta
      si de verdad se quiere salir.
   2. "Cancelar" (o la tecla Esc, o tocar afuera) cierra el aviso.
   3. "Cerrar sesión" del aviso manda a la pantalla de inicio de sesión.

   Cómo agregarlo: poner esta línea antes de </body> en cada HTML
   <script src="js/cerrar-sesion.js"></script>

   El aviso lo crea este mismo archivo, no hay que escribir HTML.
   Sus estilos están en la sección "AVISO DE CERRAR SESIÓN" de cada .css

   Nota: todo el código va dentro de (function () { ... })();
   para que sus nombres no choquen con los de otros archivos JS.
   ========================================================== */

(function () {

    // ---------- Datos ----------
    // Página a la que se va al cerrar sesión.
    // Si más adelante usan PHP, aquí va la ruta del PHP que cierra la sesión
    // (por ejemplo 'backend/cerrar_sesion.php'), y ese PHP manda al login.
    const PAGINA_LOGIN = 'iniciosesion.html';

    const botonCerrarSesion = document.getElementById('boton-cerrar_sesion');
    if (!botonCerrarSesion) {
        return; // esta página no tiene el botón
    }


    // ---------- Crear el aviso ----------
    const aviso = document.createElement('dialog');
    aviso.className = 'aviso';
    aviso.setAttribute('aria-labelledby', 'aviso-titulo');

    aviso.innerHTML = `
        <div class="aviso-caja">
            <h2 class="aviso-titulo" id="aviso-titulo">¿Cerrar sesión?</h2>
            <p class="aviso-texto">¿Estás seguro de que quieres cerrar sesión? Tendrás que volver a iniciar sesión para entrar.</p>
            <div class="aviso-botones">
                <button type="button" class="aviso-cancelar" autofocus>Cancelar</button>
                <button type="button" class="aviso-confirmar">Cerrar sesión</button>
            </div>
        </div>
    `;

    document.body.appendChild(aviso);

    const botonCancelar = aviso.querySelector('.aviso-cancelar');
    const botonConfirmar = aviso.querySelector('.aviso-confirmar');


    // ---------- Abrir, cerrar y confirmar ----------
    function abrirAviso() {
        if (typeof aviso.showModal === 'function') {
            aviso.showModal();
        } else if (confirm('¿Estás seguro de que quieres cerrar sesión?')) {
            // Navegadores muy viejos: usamos el aviso simple del navegador
            irAlLogin();
        }
    }

    function cerrarAviso() {
        aviso.close();
    }

    function irAlLogin() {
        window.location.href = PAGINA_LOGIN;
    }


    // ---------- Eventos ----------
    botonCerrarSesion.addEventListener('click', abrirAviso);
    botonCancelar.addEventListener('click', cerrarAviso);
    botonConfirmar.addEventListener('click', irAlLogin);

    // Tocar afuera del recuadro (en lo oscuro de atrás) también cierra el aviso
    aviso.addEventListener('click', function (evento) {
        if (evento.target === aviso) {
            cerrarAviso();
        }
    });

})();
