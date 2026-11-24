<?php
/* ==========================================================
   PERFIL.PHP - Perfil de un usuario
   backend/perfil.php?id=3  -> perfil de un usuario especificado
   backend/perfil.php       -> tu propio perfil
   ========================================================== */

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/post_item.php';

$miId = requerir_login();

// id de la URL; si no viene, el del usuario conectado
$id = filter_var($_GET['id'] ?? $miId, FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    responder(false, "ID de usuario no válido", [], 400);
}

try {
    $pdo = conectar();

    $stmt = $pdo->prepare(
        "SELECT id, usuario, DATE_FORMAT(creado_en, '%d/%m/%Y') AS desde
         FROM usuarios WHERE id = ?"
    );
    $stmt->execute([$id]);
    $perfil = $stmt->fetch();

    if (!$perfil)
        responder(false, "Ese usuario no existe", [], 404);

    $posts   = obtener_posts($pdo, $id);
    $meGusta = ids_con_like($pdo, $miId);

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM posts WHERE usuario_id = ?');
    $stmt->execute([$id]);
    $totalPosts = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM likes l JOIN posts p ON p.id = l.post_id WHERE p.usuario_id = ?'
    );
    $stmt->execute([$id]);
    $likesRecibidos = (int) $stmt->fetchColumn();

    $postsFormateados = [];
    foreach ($posts as $p){
        $postId = (int) $p["id"];
        $postsFormateados[] = [
            'id'                => $postId,
            'texto'             => $p['texto'],
            'autor'             => $p['autor'],
            'usuario_id'        => (int) $p['usuario_id'],
            'total_likes'       => (int) $p['total_likes'],
            'total_comentarios' => (int) $p['total_comentarios'],
            'tiempo'            => tiempo_relativo((int) $p['segundos'], $p['fecha']),
            'liked'             => isset($meGusta[$postId]),
        ];
    }

    $stmtLikes = $pdo->prepare(
    "SELECT v.id, v.texto, v.autor, v.usuario_id, v.total_likes, v.total_comentarios,
            TIMESTAMPDIFF(SECOND, l.creado_en, NOW()) AS segundos,
            DATE_FORMAT(l.creado_en, '%d/%m/%Y') AS fecha
     FROM likes l
     INNER JOIN vista_posts v ON v.id = l.post_id
     WHERE l.usuario_id = ?
     ORDER BY l.creado_en DESC, l.post_id DESC
     LIMIT 50"
    );
    $stmtLikes->execute([$id]);
    $likesRaw = $stmtLikes->fetchAll();

    $postsLikeados = [];
    foreach ($likesRaw as $p) {
        $postId = (int) $p['id'];
        $postsLikeados[] = [
            'id'                => $postId,
            'texto'             => $p['texto'],
            'autor'             => $p['autor'],
            'usuario_id'        => (int) $p['usuario_id'],
            'total_likes'       => (int) $p['total_likes'],
            'total_comentarios' => (int) $p['total_comentarios'],
            'tiempo'            => tiempo_relativo((int) $p['segundos'], $p['fecha']),
            'liked'             => isset($meGusta[$postId]),
        ];
    }

    responder(true, "Perfil cargado", [
        'es_mio'          => ($id === $miId),
        'perfil'          => [
            'id'              => (int) $perfil['id'],
            'usuario'         => $perfil['usuario'],
            'desde'           => $perfil['desde'],
            'total_posts'     => $totalPosts,
            'likes_recibidos' => $likesRecibidos,
        ],
        'posts' => $postsFormateados,
        'likes' => $postsLikeados,
    ]);

} catch (Throwable $e) {
    error_log('Tikray perfil.php: ' . $e->getMessage());
    responder(false, "Error del servidor. Intenta más tarde", [], 500);
}
