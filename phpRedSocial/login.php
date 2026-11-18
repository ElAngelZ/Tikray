<?php
/* ==========================================================
   LOGIN.PHP - Registro e inicio de sesión
   Lo llama login.js con fetch (POST) y espera JSON:
   { "success": true/false, "message": "..." }

   Un solo archivo hace las dos cosas:
   - Si llegan correo / verifContrasena  -> REGISTRO
   - Si no                               -> INICIO DE SESIÓN
   (login.js manda siempre todos los campos del formulario;
   en modo login el correo y la verificación van vacíos.)
   ========================================================== */

require_once __DIR__ . '/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(false, 'Método no permitido.', [], 405);
}

$usuario    = trim($_POST['usuario'] ?? '');
$correo     = trim($_POST['correo'] ?? '');
$contrasena = $_POST['contrasena'] ?? '';
$verif      = $_POST['verifContrasena'] ?? '';

$esRegistro = ($correo !== '' || $verif !== '');

if ($usuario === '' || $contrasena === '') {
    responder(false, 'Completa el usuario y la contraseña.', [], 400);
}

try {
    $pdo = conectar();

    /* ---------------- REGISTRO ---------------- */
    if ($esRegistro) {

        // Mismas reglas que login.js (el servidor NO se fía del navegador)
        if (mb_strlen($usuario) < 3) {
            responder(false, 'El usuario debe tener al menos 3 caracteres.', [], 400);
        }
        if (mb_strlen($usuario) > 30) {                 // VARCHAR(30) en la BD
            responder(false, 'El usuario no puede pasar de 30 caracteres.', [], 400);
        }
        if (!filter_var($correo, FILTER_VALIDATE_EMAIL) || mb_strlen($correo) > 120) {
            responder(false, 'Escribe un correo válido.', [], 400);
        }
        if (mb_strlen($contrasena) <= 6) {
            responder(false, 'La contraseña debe tener más de 6 caracteres.', [], 400);
        }
        if (strlen($contrasena) > 72) {                 // límite de bcrypt
            responder(false, 'La contraseña es demasiado larga (máximo 72).', [], 400);
        }
        if ($contrasena !== $verif) {
            responder(false, 'Las contraseñas no coinciden.', [], 400);
        }

        // ¿Ya existe el usuario o el correo?
        $stmt = $pdo->prepare('SELECT usuario, correo FROM usuarios WHERE usuario = ? OR correo = ?');
        $stmt->execute([$usuario, $correo]);
        foreach ($stmt->fetchAll() as $fila) {
            if (mb_strtolower($fila['usuario']) === mb_strtolower($usuario)) {
                responder(false, 'Ese nombre de usuario ya está en uso.', [], 409);
            }
            if (mb_strtolower($fila['correo']) === mb_strtolower($correo)) {
                responder(false, 'Ese correo ya está registrado.', [], 409);
            }
        }

        // Se guarda la contraseña CIFRADA, nunca la real
        $hash = password_hash($contrasena, PASSWORD_DEFAULT);

        try {
            $stmt = $pdo->prepare('INSERT INTO usuarios (usuario, correo, contrasena_hash) VALUES (?, ?, ?)');
            $stmt->execute([$usuario, $correo, $hash]);
        } catch (PDOException $e) {
            // 1062 = duplicado (dos personas registrándose al mismo tiempo)
            if (($e->errorInfo[1] ?? 0) === 1062) {
                responder(false, 'Ese usuario o correo ya está registrado.', [], 409);
            }
            throw $e;
        }

        responder(true, 'Cuenta creada con éxito.');
    }

    /* ---------------- INICIO DE SESIÓN ---------------- */
    $stmt = $pdo->prepare('SELECT id, usuario, contrasena_hash FROM usuarios WHERE usuario = ?');
    $stmt->execute([$usuario]);
    $fila = $stmt->fetch();

    // Mismo mensaje si falla el usuario o la contraseña (no damos pistas)
    if (!$fila || !password_verify($contrasena, $fila['contrasena_hash'])) {
        responder(false, 'Usuario o contraseña incorrectos.', [], 401);
    }

    iniciar_sesion();
    session_regenerate_id(true);                // evita robo de sesión
    $_SESSION['usuario_id'] = (int) $fila['id'];
    $_SESSION['usuario']    = $fila['usuario'];

    responder(true, 'Bienvenido, ' . $fila['usuario'] . '.');

} catch (Throwable $e) {
    error_log('Tikray login.php: ' . $e->getMessage());   // el detalle va al log, no al usuario
    responder(false, 'Error del servidor. Intenta más tarde.', [], 500);
}
