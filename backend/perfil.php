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
        "SELECT id, usuario, avatar, DATE_FORMAT(creado_en, '%d/%m/%Y') AS desde
         FROM usuarios WHERE id = ?"
    );
    $stmt->execute([$id]);
    $perfil = $stmt->fetch();

    if (!$perfil)
        responder(false, "Ese usuario no existe", [], 404);

    $posts   = obtener_posts($pdo, $id);
    $meGusta = ids_con_like($pdo, $miId);
    $misReposts = ids_con_repost($pdo, $miId);

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM posts WHERE usuario_id = ?');
    $stmt->execute([$id]);
    $totalPosts = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare(
        'SELECT COUNT(*) FROM likes l JOIN posts p ON p.id = l.post_id WHERE p.usuario_id = ?'
    );
    $stmt->execute([$id]);
    $likesRecibidos = (int) $stmt->fetchColumn();

    // Seguidores (usuarios que siguen a $id) y seguidos (usuarios a los que sigue $id)
    $stmtSeguidores = $pdo->prepare('SELECT COUNT(*) FROM seguidores WHERE seguido_id = ?');
    $stmtSeguidores->execute([$id]);
    $totalSeguidores = (int) $stmtSeguidores->fetchColumn();

    $stmtSeguidos = $pdo->prepare('SELECT COUNT(*) FROM seguidores WHERE seguidor_id = ?');
    $stmtSeguidos->execute([$id]);
    $totalSeguidos = (int) $stmtSeguidos->fetchColumn();

    $siguiendo = false;
    if ($id !== $miId) {
        $stmtLoSigo = $pdo->prepare(
            'SELECT 1 FROM seguidores WHERE seguidor_id = ? AND seguido_id = ?'
        );
        $stmtLoSigo->execute([$miId, $id]);
        $siguiendo = (bool) $stmtLoSigo->fetchColumn();
    }

    // Listas opcionales para ver quiénes son seguidores y seguidos
    $stmtListaSeguidores = $pdo->prepare(
        'SELECT u.id, u.usuario
         FROM seguidores s
         INNER JOIN usuarios u ON u.id = s.seguidor_id
         WHERE s.seguido_id = ?
         ORDER BY s.creado_en DESC, u.usuario ASC
         LIMIT 100'
    );
    $stmtListaSeguidores->execute([$id]);
    $seguidoresLista = array_map(static function ($row) {
        return [
            'id'      => (int) $row['id'],
            'usuario' => $row['usuario'],
        ];
    }, $stmtListaSeguidores->fetchAll());

    $stmtListaSeguidos = $pdo->prepare(
        'SELECT u.id, u.usuario
         FROM seguidores s
         INNER JOIN usuarios u ON u.id = s.seguido_id
         WHERE s.seguidor_id = ?
         ORDER BY s.creado_en DESC, u.usuario ASC
         LIMIT 100'
    );
    $stmtListaSeguidos->execute([$id]);
    $seguidosLista = array_map(static function ($row) {
        return [
            'id'      => (int) $row['id'],
            'usuario' => $row['usuario'],
        ];
    }, $stmtListaSeguidos->fetchAll());
    
    $postsFormateados = [];
    foreach ($posts as $p){
        $postId = (int) $p["id"];
        $stmtCountRepost = $pdo->prepare('SELECT COUNT(*) FROM reposts WHERE post_id = ?');
        $stmtCountRepost->execute([$postId]);
        $totalReposts = (int) $stmtCountRepost->fetchColumn();
        $postsFormateados[] = [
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
            'reposted'          => isset($misReposts[$postId]),
        ];
    }

    $stmtLikes = $pdo->prepare(
    "SELECT v.id, v.texto, v.autor, v.autor_avatar, v.usuario_id, v.total_likes, v.total_comentarios,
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
        $stmtCountRepost = $pdo->prepare('SELECT COUNT(*) FROM reposts WHERE post_id = ?');
        $stmtCountRepost->execute([$postId]);
        $totalReposts = (int) $stmtCountRepost->fetchColumn();
        $postsLikeados[] = [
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
            'reposted'          => isset($misReposts[$postId]),
        ];
    }

    $stmtReposts = $pdo->prepare(
        "SELECT v.id, v.texto, v.autor, v.autor_avatar, v.usuario_id, v.total_likes, v.total_comentarios,
                TIMESTAMPDIFF(SECOND, r.creado_en, NOW()) AS segundos,
                DATE_FORMAT(r.creado_en, '%d/%m/%Y') AS fecha,
                (SELECT COUNT(*) FROM reposts r2 WHERE r2.post_id = v.id) AS total_reposts
         FROM reposts r
         INNER JOIN vista_posts v ON v.id = r.post_id
         WHERE r.usuario_id = ?
         ORDER BY r.creado_en DESC, r.post_id DESC
         LIMIT 50"
    );
    $stmtReposts->execute([$id]);
    $repostsRaw = $stmtReposts->fetchAll();

    $postsReposteados = [];
    foreach ($repostsRaw as $p) {
        $postId = (int) $p['id'];
        $postsReposteados[] = [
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

    responder(true, "Perfil cargado", [
        'es_mio'          => ($id === $miId),
        'siguiendo' => $siguiendo,
        'perfil'          => [
            'id'              => (int) $perfil['id'],
            'usuario'         => $perfil['usuario'],
            'avatar'           => $perfil['avatar'] ?: 'img/jose_torres.jpg',
            'desde'           => $perfil['desde'],
            'total_posts'     => $totalPosts,
            'likes_recibidos' => $likesRecibidos,
            'total_seguidores' => $totalSeguidores,
            'total_seguidos'   => $totalSeguidos,
        ],
        'posts' => $postsFormateados,
        'likes' => $postsLikeados,
        'reposts'    => $postsReposteados,
        'seguidores'=> $seguidoresLista,
        'seguidos'  => $seguidosLista,
    ]);

} catch (Throwable $e) {
    error_log('Tikray perfil.php: ' . $e->getMessage());
    responder(false, "Error del servidor. Intenta más tarde", [], 500);
}
