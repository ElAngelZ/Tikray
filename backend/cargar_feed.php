<?php
/* ==========================================================
   CARGAR_FEED.PHP - Página principal (feed) leída de la base de datos
   Devuelve los posts reales y populares en JSON
   ========================================================== */

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/post_item.php';

$usuarioId = requerir_login();

try {
    $pdo        = conectar();
    $posts      = obtener_posts($pdo);
    $meGusta    = ids_con_like($pdo, $usuarioId);
    $misReposts = ids_con_repost($pdo, $usuarioId);
    $populares  = obtener_populares($pdo);

    $postsFormateados = [];
    foreach ($posts as $p) {
        $postId = (int) $p['id'];
        $postsFormateados[] = [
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

    $popularesFormateados = [];
    foreach ($populares as $pop) {
        $popularesFormateados[] = [
            'id'          => (int) $pop['id'],
            'texto'       => $pop['texto'],
            'autor'       => $pop['autor'],
            'total_likes' => (int) $pop['total_likes'],
        ];
    }

    responder(true, 'Posts cargados', [
        'mi_usuario' => $_SESSION['usuario'] ?? '',
        'posts'      => $postsFormateados,
        'populares'  => $popularesFormateados,
    ]);
} catch (Throwable $e) {
    error_log('Tikray cargar_feed.php: ' . $e->getMessage());
    responder(false, 'Error del servidor. Intenta más tarde.', [], 500);
}
