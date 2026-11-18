<?php
/* ==========================================================
   LOGOUT.PHP - Cerrar sesión
   Lo usa el botón "Cerrar sesión" que dibuja menu.php (un
   formulario POST, así funciona sin JavaScript). También
   acepta GET por si el JS prefiere: location.href = 'backend/logout.php'
   ========================================================== */

require_once __DIR__ . '/conexion.php';

iniciar_sesion();
$_SESSION = [];                                   // vacía los datos
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();                                // borra la sesión del servidor

header('Location: ' . raiz_url() . 'iniciosesion.html');
exit;