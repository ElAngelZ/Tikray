<?php
/* ==========================================================
   REPOST.PHP - Alterna repostear / quitar repost de un post
   ========================================================== */

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/post_item.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(false, 'Método no permitido.', [], 405);
}

$miId = requerir_login();

$rawPostId = $_POST['post_id'] ?? null;
$postId = filter_var($rawPostId, FILTER_VALIDATE_INT);

if ($postId === false || $postId < 1) {
    responder(false, 'ID de post no válido.', [], 400);
}

try {
    $pdo = conectar();

    $stmtPost = $pdo->prepare('SELECT id, usuario_id FROM posts WHERE id = ?');
    $stmtPost->execute([$postId]);
    $post = $stmtPost->fetch();
    if (!$post) {
        responder(false, 'La publicación no existe.', [], 404);
    }

    $pdo->beginTransaction();

    $stmtCheck = $pdo->prepare(
        'SELECT 1 FROM reposts WHERE usuario_id = ? AND post_id = ?'
    );
    $stmtCheck->execute([$miId, $postId]);
    $yaReposteado = (bool) $stmtCheck->fetchColumn();

    if ($yaReposteado) {
        $stmtDelete = $pdo->prepare(
            'DELETE FROM reposts WHERE usuario_id = ? AND post_id = ?'
        );
        $stmtDelete->execute([$miId, $postId]);
        $reposted = false;
    } else {
        $stmtInsert = $pdo->prepare(
            'INSERT INTO reposts (usuario_id, post_id) VALUES (?, ?)'
        );
        $stmtInsert->execute([$miId, $postId]);
        $reposted = true;
        crear_notificacion($pdo, (int) $post['usuario_id'], $miId, 'repost', $postId);
    }

    $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM reposts WHERE post_id = ?');
    $stmtCount->execute([$postId]);
    $totalReposts = (int) $stmtCount->fetchColumn();

    $pdo->commit();

    responder(true, $reposted ? 'Publicación reposteada.' : 'Repost eliminado.', [
        'post_id'       => $postId,
        'reposted'      => $reposted,
        'total_reposts' => $totalReposts,
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Tikray repost.php: ' . $e->getMessage());
    responder(false, 'Error del servidor. Intenta más tarde.', [], 500);
}