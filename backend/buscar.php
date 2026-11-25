<?php
/* ==========================================================
   BUSCAR.PHP - Busca publicaciones y usuarios en MySQL
   GET: backend/buscar.php?q=texto  ->  JSON { success, posts, usuarios }
   ========================================================== */

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/post_item.php';

$usuarioId = requerir_login();
$q = trim($_GET['q'] ?? '');

try {
    $pdo     = conectar();
    $meGusta = ids_con_like($pdo, $usuarioId);

    if ($q === '') {
        $postsRaw = obtener_posts($pdo);
        $usuarios = [];
    } else {
        $like = '%' . $q . '%';

        $stmtPosts = $pdo->prepare(
            "SELECT v.id, v.texto, v.autor, v.autor_avatar, v.usuario_id, v.total_likes, v.total_comentarios,
                    TIMESTAMPDIFF(SECOND, v.creado_en, NOW()) AS segundos,
                    DATE_FORMAT(v.creado_en, '%d/%m/%Y') AS fecha
             FROM vista_posts v
             WHERE v.texto LIKE ? OR v.autor LIKE ?
             ORDER BY v.creado_en DESC, v.id DESC
             LIMIT 50"
        );
        $stmtPosts->execute([$like, $like]);
        $postsRaw = $stmtPosts->fetchAll();

        $stmtUsers = $pdo->prepare(
            'SELECT id, usuario, avatar FROM usuarios WHERE usuario LIKE ? ORDER BY usuario ASC LIMIT 20'
        );
        $stmtUsers->execute([$like]);
        $usuarios = $stmtUsers->fetchAll();
    }

    $posts = [];
    foreach ($postsRaw as $p) {
        $postId = (int) $p['id'];
        $stmtCountRepost = $pdo->prepare('SELECT COUNT(*) FROM reposts WHERE post_id = ?');
        $stmtCountRepost->execute([$postId]);
        $totalReposts = (int) $stmtCountRepost->fetchColumn();
        $posts[] = [
            'id'                => $postId,
            'texto'             => $p['texto'],
            'autor'             => $p['autor'],
            'avatar'            => $p['autor_avatar'] ?: 'img/jose_torres.jpg',
            'usuario_id'        => (int) $p['usuario_id'],
            'total_likes'       => (int) $p['total_likes'],
            'total_comentarios' => (int) $p['total_comentarios'],
            'total_reposts'     => $totalReposts,
            'tiempo'            => tiempo_relativo((int) $p['segundos'], $p['fecha']),
            'liked'             => isset($meGusta[$postId]),
        ];
    }

    $usuariosFormateados = array_map(function ($u) {
        return [
            'id'      => (int) $u['id'],
            'usuario' => $u['usuario'],
            'avatar' => $u['avatar'] ?? 'img/jose_torres.jpg'
        ];
    }, $usuarios);

    responder(true, 'Búsqueda completada', [
        'posts'    => $posts,
        'usuarios' => $usuariosFormateados,
    ]);
} catch (Throwable $e) {
    error_log('Tikray buscar.php: ' . $e->getMessage());
    responder(false, 'Error del servidor. Intenta más tarde', [], 500);
}