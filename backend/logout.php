<?php
require 'conexion.php';

$_SESSION = [];   // vacía los datos de sesión

if (ini_get('session.use_cookies')) {   // borra la cookie del navegador
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}

session_destroy();
header('Location: login.php');
exit;