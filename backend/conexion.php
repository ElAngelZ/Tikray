<?php
/* ==========================================================
   CONEXION.PHP - Conexión a MySQL (PDO) y funciones comunes
   Lo cargan con require_once todos los demás archivos de backend/.
   Compatible con PHP 7.4+
   ========================================================== */

const DB_HOST = 'localhost';
const DB_NAME = 'tikray';
const DB_USER = 'root';
const DB_PASS = '';            // XAMPP / WAMP: root sin contraseña


// Devuelve siempre la MISMA conexión (se crea solo la primera vez).
function conectar() {
    static $pdo = null;

    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    }
    return $pdo;
}

// Respuesta JSON con el formato que espera el JavaScript:
// { "success": true/false, "message": "texto", ...datos extra }
function responder($success, $message, $extra = [], $codigo = 200) {
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(
        array_merge(['success' => $success, 'message' => $message], $extra),
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

// Abre $_SESSION (una sola vez).
function iniciar_sesion() {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'lifetime' => 86400,      // 1 dia
            'path'     => '/',        // la cookie sirve en todo el sitio
            'httponly' => true,       // JavaScript no puede leerla
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

// Para endpoints JSON: devuelve el id del usuario o responde 401.
function requerir_login() {
    iniciar_sesion();
    if (empty($_SESSION['usuario_id'])) {
        responder(false, 'Debes iniciar sesión.', [], 401);
    }
    return (int) $_SESSION['usuario_id'];
}

// Ruta web de la raíz del proyecto ("/" o "/Tikray/"): sirve para que
// css/, js/ y los .html se encuentren desde las páginas de backend/.
function raiz_url() {
    $carpeta = str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'])));
    return rtrim($carpeta, '/') . '/';
}

// Para páginas completas: sin sesión -> manda a iniciosesion.html.
function exigir_sesion_pagina() {
    iniciar_sesion();
    if (empty($_SESSION['usuario_id'])) {
        header('Location: ' . raiz_url() . 'iniciosesion.html');
        exit;
    }
    return (int) $_SESSION['usuario_id'];
}

// Escapa texto antes de ponerlo en HTML (nadie puede meter <script> en un post).
function e($texto) {
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

// "ahora", "5 min", "3 h", "2 d" o la fecha si es más viejo.
function tiempo_relativo($segundos, $fecha) {
    if ($segundos < 60)     return 'ahora';
    if ($segundos < 3600)   return floor($segundos / 60) . ' min';
    if ($segundos < 86400)  return floor($segundos / 3600) . ' h';
    if ($segundos < 604800) return floor($segundos / 86400) . ' d';
    return $fecha;
}