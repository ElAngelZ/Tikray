<?php
/* ==========================================================
   DAR_LIKE.PHP - Pone o quita el me gusta (como darLike() de principal.js)
   POST: post_id  ->  JSON { success, message, liked, total_likes }
   ========================================================== */

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/post_item.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(false, 'Método no permitido.', [], 405);
}

$usuarioId = requerir_login();
$postId = filter_var($_POST['post_id'] ?? '', FILTER_VALIDATE_INT);
if ($postId === false || $postId < 1) {
    responder(false, 'Post no válido.', [], 400);
}

try {
    $pdo = conectar();
    $stmt = $pdo->prepare('SELECT id, usuario_id FROM posts WHERE id = ?');
    $stmt->execute([$postId]);
    $post = $stmt->fetch();
    if (!$post) {
        responder(false, 'Ese post no existe.', [], 404);
    }

    $stmt = $pdo->prepare('DELETE FROM likes WHERE usuario_id = ? AND post_id = ?');
    $stmt->execute([$usuarioId, $postId]);

    if ($stmt->rowCount() > 0) {
        $liked = false;
    } else {
        $stmt = $pdo->prepare('INSERT IGNORE INTO likes (usuario_id, post_id) VALUES (?, ?)');
        $stmt->execute([$usuarioId, $postId]);
        $liked = true;
        crear_notificacion($pdo, (int) $post['usuario_id'], $usuarioId, 'like', $postId);
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM likes WHERE post_id = ?');
    $stmt->execute([$postId]);

    responder(true, $liked ? 'Like agregado.' : 'Like quitado.', [
        'liked'       => $liked,
        'total_likes' => (int) $stmt->fetchColumn(),
    ]);
} catch (Throwable $e) {
    error_log('Tikray dar_like.php: ' . $e->getMessage());
    responder(false, 'Error del servidor. Intenta más tarde.', [], 500);
}