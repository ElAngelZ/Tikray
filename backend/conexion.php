<?php
// ==========================================================
//  conexion.php - Conexión a la BD, sesión y funciones de ayuda
//  Todos los demás archivos PHP hacen: require 'conexion.php';
// ==========================================================

const DB_HOST = 'localhost';
const DB_NAME = 'tikray';
const DB_USER = 'root';   // usuario por defecto de XAMPP
const DB_PASS = '';       // XAMPP no trae contraseña por defecto


try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,  // errores como excepciones
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,        // filas como arreglos asociativos
            PDO::ATTR_EMULATE_PREPARES   => false,                   // sentencias preparadas reales
        ]
    );
} catch (PDOException $e) {
    error_log('Error de conexión: ' . $e->getMessage());

    // 1. Avisamos al navegador que la respuesta será un JSON
    header('Content-Type: application/json');
    http_response_code(500);

    // 2. Imprimimos un JSON limpio en lugar de texto plano
    echo json_encode(['success' => false, 'message' => 'No se pudo conectar a la base de datos.'
    ]);
    exit;
}

// ---------- Sesión ----------
session_set_cookie_params([
    'httponly' => true,   // JavaScript no puede leer la cookie de sesión
    'samesite' => 'Lax',  // protección extra contra CSRF
]);
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Cargar datos de usuario en sesión si está logueado
if (isset($_SESSION['usuario_id']) && !isset($_SESSION['avatar_url'])) {
    $stmt = $pdo->prepare('SELECT avatar_url FROM usuarios WHERE id = :id');
    $stmt->execute([':id' => $_SESSION['usuario_id']]);
    $user = $stmt->fetch();
    if ($user) {
        $_SESSION['avatar_url'] = $user['avatar_url'];
    }
}

// ---------- Funciones de ayuda ----------

// Escapa texto antes de imprimirlo en HTML (evita XSS). Úsala SIEMPRE.
function e($texto): string
{
    return htmlspecialchars((string) $texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function usuario_logueado(): bool
{
    return isset($_SESSION['usuario_id']);
}

// Pone esto al inicio de toda página privada
function requerir_login(): void
{
    if (!usuario_logueado()) {
        header('Location: login.php');
        exit;
    }
}

// Token anti-CSRF: evita que otra página mande formularios en nombre del usuario
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_valido($token): bool
{
    return is_string($token)
        && isset($_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $token);
}

?>