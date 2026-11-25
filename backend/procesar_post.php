<?php
/* ==========================================================
   PROCESAR_POST.PHP - Guarda un post nuevo
   POST: texto   ->   JSON { success, message, post_id, autor, avatar }
   ========================================================== */

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/post_item.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(false, 'Método no permitido.', [], 405);
}

$usuarioId = requerir_login();
$texto = trim($_POST['texto'] ?? '');

if ($texto === '') {
    responder(false, 'El post no puede estar vacío.', [], 400);
}
if (mb_strlen($texto) > 280) {
    responder(false, 'El post no puede pasar de 280 caracteres.', [], 400);
}

try {
    $pdo  = conectar();
    $stmt = $pdo->prepare('INSERT INTO posts (usuario_id, texto) VALUES (?, ?)');
    $stmt->execute([$usuarioId, $texto]);
    $postId = (int) $pdo->lastInsertId();

    notificar_menciones($pdo, $texto, $usuarioId, $postId);

    $stmtAvatar = $pdo->prepare('SELECT avatar FROM usuarios WHERE id = ?');
    $stmtAvatar->execute([$usuarioId]);
    $avatarActual = $stmtAvatar->fetchColumn() ?: 'img/jose_torres.jpg';

    responder(true, 'Post publicado.', [
        'post_id'    => $postId,
        'usuario_id' => $usuarioId,
        'autor'      => $_SESSION['usuario'],
        'avatar'     => $avatarActual,
    ]);
} catch (Throwable $e) {
    error_log('Tikray procesar_post.php: ' . $e->getMessage());
    responder(false, 'Error del servidor. Intenta más tarde.', [], 500);
}