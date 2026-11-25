<?php
/* ==========================================================
   BUSCAR.PHP - Busca publicaciones y usuarios en MySQL
   GET: backend/buscar.php?q=texto  ->  JSON { success, posts, usuarios }
   ========================================================== */

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/post_item.php';

$miId = requerir_login();
$q = trim($_GET['q'] ?? '');

try {
    $pdo = conectar();
    $meGusta = ids_con_like($pdo, $miId);
    $misReposts = ids_con_repost($pdo, $miId);

    $posts = [];
    $usuarios = [];

    if ($q !== '') {
        $like = '%' . $q . '%';

        $stmtPosts = $pdo->prepare(
            "SELECT v.id, v.texto, v.autor, v.autor_avatar, v.usuario_id, v.total_likes, v.total_comentarios,
                    (SELECT COUNT(*) FROM reposts r WHERE r.post_id = v.id) AS total_reposts,
                    TIMESTAMPDIFF(SECOND, v.creado_en, NOW()) AS segundos,
                    DATE_FORMAT(v.creado_en, '%d/%m/%Y') AS fecha
             FROM vista_posts v
             WHERE v.texto LIKE ? OR v.autor LIKE ?
             ORDER BY v.creado_en DESC
             LIMIT 30"
        );
        $stmtPosts->execute([$like, $like]);

        $stmtUsers = $pdo->prepare(
            'SELECT u.id, u.usuario, u.avatar,
                    (SELECT COUNT(*) FROM seguidores s WHERE s.seguidor_id = ? AND s.seguido_id = u.id) AS siguiendo
             FROM usuarios u
             WHERE u.usuario LIKE ?
             ORDER BY u.usuario ASC
             LIMIT 20'
        );
        $stmtUsers->execute([$miId, $like]);
    } else {
        $stmtPosts = $pdo->prepare(
            "SELECT v.id, v.texto, v.autor, v.autor_avatar, v.usuario_id, v.total_likes, v.total_comentarios,
                    (SELECT COUNT(*) FROM reposts r WHERE r.post_id = v.id) AS total_reposts,
                    TIMESTAMPDIFF(SECOND, v.creado_en, NOW()) AS segundos,
                    DATE_FORMAT(v.creado_en, '%d/%m/%Y') AS fecha
             FROM vista_posts v
             ORDER BY v.creado_en DESC
             LIMIT 20"
        );
        $stmtPosts->execute();

        $stmtUsers = $pdo->prepare(
            'SELECT u.id, u.usuario, u.avatar,
                    (SELECT COUNT(*) FROM seguidores s WHERE s.seguidor_id = ? AND s.seguido_id = u.id) AS siguiendo
             FROM usuarios u
             WHERE u.id <> ?
             ORDER BY u.id DESC
             LIMIT 10'
        );
        $stmtUsers->execute([$miId, $miId]);
    }

    foreach ($stmtPosts->fetchAll() as $p) {
        $postId = (int) $p['id'];
        $posts[] = [
            'id'                => $postId,
            'texto'             => $p['texto'],
            'autor'             => $p['autor'],
            'avatar'            => $p['autor_avatar'] ?: 'img/jose_torres.jpg',
            'usuario_id'        => (int) $p['usuario_id'],
            'total_likes'       => (int) $p['total_likes'],
            'total_comentarios' => (int) $p['total_comentarios'],
            'total_reposts'     => (int) $p['total_reposts'],
            'tiempo'            => tiempo_relativo((int) $p['segundos'], $p['fecha']),
            'liked'             => isset($meGusta[$postId]),
            'reposted'          => isset($misReposts[$postId]),
        ];
    }

    foreach ($stmtUsers->fetchAll() as $u) {
        $usuarios[] = [
            'id'        => (int) $u['id'],
            'usuario'   => $u['usuario'],
            'avatar'    => $u['avatar'] ?: 'img/jose_torres.jpg',
            'siguiendo' => (bool) $u['siguiendo'],
        ];
    }

    responder(true, 'Búsqueda completada.', [
        'posts'    => $posts,
        'usuarios' => $usuarios,
    ]);
} catch (Throwable $e) {
    error_log('Tikray buscar.php: ' . $e->getMessage());
    responder(false, 'Error del servidor. Intenta más tarde.', [], 500);
}