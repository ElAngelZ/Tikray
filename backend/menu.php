<?php
/* ==========================================================
   MENU.PHP - Menú lateral izquierdo (mismo HTML que tikrayprinc.html)
   Lo usan index.php y perfil.php:  render_menu();
   El botón "Cerrar sesión" es un formulario POST a logout.php,
   así funciona sin necesidad de JavaScript.
   ========================================================== */

function render_menu() {
    echo <<<HTML
        <nav class="menu">
            <h1 class="logo">Tikray</h1>
            <ul class="menu-lista">
                <li><a href="backend/index.php" class="menu-link">Inicio</a></li>
                <li><a href="tikray-search.html" class="menu-link">Explorar</a></li>
                <li><a href="tikraynoti.html" class="menu-link">Notificaciones</a></li>
                <li><a href="backend/perfil.php" class="menu-link">Perfil</a></li>
            </ul>
            <form action="backend/logout.php" method="post">
                <button type="submit" class="boton-cerrar_sesion" id="boton-cerrar_sesion">Cerrar sesión</button>
            </form>
        </nav>

HTML;
}