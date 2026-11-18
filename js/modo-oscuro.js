/* ==========================================================
   MODO-OSCURO.JS - Cambia entre modo claro y modo oscuro
   Se usa en TODAS las páginas (login, inicio, explorar,
   notificaciones y perfil).

   Cómo funciona:
   1. Al abrir la página revisa si la persona ya eligió un tema
      (se guarda en el navegador) o, si nunca eligió, usa el
      tema de su computadora.
   2. Pone o quita la clase "oscuro" en el <body>.
      Los archivos .css cambian todos los colores con esa clase.
   3. El botón con clase "modo_oscuro" cambia el tema.

   Cómo agregarlo: poner esta línea antes de </body> en cada HTML
   <script src="js/modo-oscuro.js"></script>

   Nota: todo el código va dentro de (function () { ... })();
   para que sus nombres no choquen con los de otros archivos JS.
   ========================================================== */

(function () {

    // ---------- Elementos y datos ----------
    const botonOscuro = document.querySelector('.modo_oscuro'); // si la página no lo tiene, no pasa nada
    const CLAVE_TEMA = 'tikray-tema';


    // ---------- Guardar y leer el tema elegido ----------
    function leerTemaGuardado() {
        try {
            return localStorage.getItem(CLAVE_TEMA);
        } catch (error) {
            return null; // el navegador no deja guardar: seguimos sin guardar
        }
    }

    function guardarTema(tema) {
        try {
            localStorage.setItem(CLAVE_TEMA, tema);
        } catch (error) {
            // no pasa nada si no se puede guardar
        }
    }


    // ---------- Decidir qué tema usar al abrir la página ----------
    function debeSerOscuro() {
        const guardado = leerTemaGuardado();

        if (guardado === 'oscuro') {
            return true;
        }
        if (guardado === 'claro') {
            return false;
        }

        // Nunca eligió: usamos el tema de su computadora o celular
        return window.matchMedia('(prefers-color-scheme: dark)').matches;
    }


    // ---------- Poner el tema ----------
    function aplicarTema(oscuro) {
        document.body.classList.toggle('oscuro', oscuro);

        if (botonOscuro) {
            botonOscuro.textContent = oscuro ? 'Modo claro' : 'Modo oscuro';
            botonOscuro.setAttribute('aria-pressed', oscuro);
        }
    }

    function cambiarTema() {
        const ahoraOscuro = !document.body.classList.contains('oscuro');

        // Esta clase hace que los colores cambien poco a poco (lo define el CSS)
        document.body.classList.add('cambiando-tema');
        aplicarTema(ahoraOscuro);
        guardarTema(ahoraOscuro ? 'oscuro' : 'claro');

        setTimeout(function () {
            document.body.classList.remove('cambiando-tema');
        }, 350);
    }


    // ---------- Eventos ----------
    if (botonOscuro) {
        botonOscuro.addEventListener('click', cambiarTema);
    }

    // Dejar el tema listo al abrir la página
    aplicarTema(debeSerOscuro());

})();
