<?php
/* ==========================================================
   PROCESAR_POST.PHP - Guarda un post nuevo
   Recibe POST con "texto". Responde JSON.
   (Listo para cuando principal.js lo llame con fetch.)
   ========================================================== */

require_once __DIR__ . '/conexion.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(false, 'Método no permitido.', [], 405);
}

$usuarioId = requerir_login();                   // sin sesión -> 401

$texto = trim($_POST['texto'] ?? '');

if ($texto === '') {
    responder(false, 'El post no puede estar vacío.', [], 400);
}
if (mb_strlen($texto) > 280) {                   // mismo MAXIMO que principal.js
    responder(false, 'El post no puede pasar de 280 caracteres.', [], 400);
}

try {
    $pdo = conectar();
    $stmt = $pdo->prepare('INSERT INTO posts (usuario_id, texto) VALUES (?, ?)');
    $stmt->execute([$usuarioId, $texto]);

    responder(true, 'Post publicado.', [
        'post_id' => (int) $pdo->lastInsertId(),
        'autor'   => $_SESSION['usuario'],
    ]);
} catch (Throwable $e) {
    error_log('Tikray procesar_post.php: ' . $e->getMessage());
    responder(false, 'Error del servidor. Intenta más tarde.', [], 500);
}
