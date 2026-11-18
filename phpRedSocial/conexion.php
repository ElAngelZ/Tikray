<?php
/* ==========================================================
   CONEXION.PHP - Conexión a la base de datos y funciones comunes
   Lo usan TODOS los demás archivos PHP con require_once.
   ========================================================== */

const DB_HOST = 'localhost';
const DB_NAME = 'tikray';
const DB_USER = 'root';
const DB_PASS = '';          // XAMPP/WAMP: root sin contraseña por defecto

// Devuelve SIEMPRE la misma conexión (se crea solo la primera vez).
function conectar() {
    static $pdo = null;

    if ($pdo === null) {
        $pdo = new PDO(
            'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
            DB_USER,
            DB_PASS,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // errores como excepciones
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,                  // sentencias preparadas reales
            ]
        );
    }
    return $pdo;
}

// Responde en JSON con el formato que espera el JavaScript:
// { "success": true/false, "message": "texto" } y termina el script.
function responder($success, $message, $extra = [], $codigo = 200) {
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(
        array_merge(['success' => $success, 'message' => $message], $extra),
        JSON_UNESCAPED_UNICODE
    );
    exit;
}

// Abre la sesión de PHP (una sola vez).
function iniciar_sesion() {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params([
            'path'     => '/',
            'httponly' => true,      // JavaScript no puede leer la cookie
            'samesite' => 'Lax',
        ]);
        session_start();
    }
}

// Para los archivos que exigen haber iniciado sesión.
// Devuelve el id del usuario o corta con error 401.
function requerir_login() {
    iniciar_sesion();
    if (empty($_SESSION['usuario_id'])) {
        responder(false, 'Debes iniciar sesión.', [], 401);
    }
    return (int) $_SESSION['usuario_id'];
}
