<?php
// ==========================================================
//  login.php - Autenticación y registro
//  Recibe POST con action=login|registro
//  Devuelve JSON para AJAX, redirige en login exitoso
// ==========================================================

header('Content-Type: application/json; charset=utf-8');

require 'conexion.php';

// Si es GET, mandamos a la página HTML
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    header('Location: ../iniciosesion.html');
    exit;
}

function responder(int $codigo, array $datos): void
{
    http_response_code($codigo);
    echo json_encode($datos, JSON_UNESCAPED_UNICODE);
    exit;
}

$accion = $_POST['accion'] ?? 'login';
$usuario = trim($_POST['usuario'] ?? '');
$correo = trim($_POST['correo'] ?? '');
$clave = $_POST['contrasena'] ?? '';

// ---------------- REGISTRO ----------------
if ($accion === 'registro') {
    if ($usuario === '' || $clave === '' || $correo === '') {
        responder(400, ['success' => false, 'message' => 'Completa todos los campos.']);
    } elseif (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $usuario)) {
        responder(400, ['success' => false, 'message' => 'El usuario debe tener 3-30 caracteres (letras, números, _).']);
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 120) {
        responder(400, ['success' => false, 'message' => 'Correo inválido.']);
    } elseif (strlen($clave) <= 6) {
        responder(400, ['success' => false, 'message' => 'La contraseña debe tener más de 6 caracteres.']);
    } else {
        try {
            $stmt = $pdo->prepare(
                'INSERT INTO usuarios (usuario, correo, contrasena_hash)
                 VALUES (:usuario, :correo, :hash)'
            );
            $stmt->execute([
                ':usuario' => $usuario,
                ':correo'  => $correo,
                ':hash'    => password_hash($clave, PASSWORD_DEFAULT),
            ]);

            responder(200, ['success' => true, 'message' => '¡Cuenta creada! Inicia sesión.']);

        } catch (PDOException $ex) {
            if ($ex->getCode() === '23000') {
                responder(409, ['success' => false, 'message' => 'Usuario o correo ya registrado.']);
            }
            error_log($ex->getMessage());
            responder(500, ['success' => false, 'message' => 'Error del servidor.']);
        }
    }
}

// ---------------- INICIO DE SESIÓN ----------------
else {
    if ($usuario === '' || $clave === '') {
        responder(400, ['success' => false, 'message' => 'Usuario y contraseña requeridos.']);
    }

    $stmt = $pdo->prepare(
        'SELECT id, usuario, contrasena_hash FROM usuarios WHERE usuario = :usuario'
    );
    $stmt->execute([':usuario' => $usuario]);
    $fila = $stmt->fetch();

    if ($fila && password_verify($clave, $fila['contrasena_hash'])) {
        session_regenerate_id(true);
        $_SESSION['usuario_id'] = (int) $fila['id'];
        $_SESSION['usuario'] = $fila['usuario'];

        responder(200, ['success' => true, 'redirect' => 'index.php']);
    }

    responder(401, ['success' => false, 'message' => 'Usuario o contraseña incorrectos.']);
}