<?php
/* backend/procesar_comentario.php */
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/post_item.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(false, 'Método no permitido.', [], 405);
}

$usuarioId = requerir_login();
$postId = filter_var($_POST['post_id'] ?? '', FILTER_VALIDATE_INT);
$texto  = trim($_POST['texto'] ?? '');

if ($postId === false || $postId < 1) {
    responder(false, 'Post no válido.', [], 400);
}
if ($texto === '') {
    responder(false, 'El comentario no puede estar vacío.', [], 400);
}
if (mb_strlen($texto) > 280) {
    responder(false, 'El comentario no puede pasar de 280 caracteres.', [], 400);
}

try {
    $pdo = conectar();
    $stmt = $pdo->prepare('SELECT id, usuario_id FROM posts WHERE id = ?');
    $stmt->execute([$postId]);
    $post = $stmt->fetch();
    if (!$post) {
        responder(false, 'Ese post no existe.', [], 404);
    }

    $stmt = $pdo->prepare('INSERT INTO comentarios (post_id, usuario_id, texto) VALUES (?, ?, ?)');
    $stmt->execute([$postId, $usuarioId, $texto]);
    $comentarioId = (int) $pdo->lastInsertId();

    crear_notificacion($pdo, (int) $post['usuario_id'], $usuarioId, 'comentario', $postId);
    notificar_menciones($pdo, $texto, $usuarioId, $postId);

    $stmtCount = $pdo->prepare('SELECT COUNT(*) FROM comentarios WHERE post_id = ?');
    $stmtCount->execute([$postId]);

    $stmtAvatar = $pdo->prepare('SELECT avatar FROM usuarios WHERE id = ?');
    $stmtAvatar->execute([$usuarioId]);
    $avatar = $stmtAvatar->fetchColumn() ?: 'img/jose_torres.jpg';

    responder(true, 'Comentario publicado.', [
        'comentario' => [
            'id'         => $comentarioId,
            'texto'      => $texto,
            'usuario_id' => $usuarioId,
            'autor'      => $_SESSION['usuario'],
            'avatar'     => $avatar,
            'tiempo'     => 'ahora',
        ],
        'total_comentarios' => (int) $stmtCount->fetchColumn(),
    ]);
} catch (Throwable $e) {
    error_log('Tikray procesar_comentario.php: ' . $e->getMessage());
    responder(false, 'Error del servidor. Intenta más tarde.', [], 500);
}