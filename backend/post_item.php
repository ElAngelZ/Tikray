<?php
/* ==========================================================
   POST_ITEM.PHP - Todo lo de los posts que comparten index.php y perfil.php
   - obtener_posts():  lee de la vista vista_posts (sin escribir JOINs)
   - ids_con_like():   qué posts ya tienen el like de este usuario
   - obtener_populares(): los 3 posts con más likes (columna derecha)
   - render_post():    dibuja UN post con el mismo HTML que tikrayprinc.html
   ========================================================== */

// Posts (todos, o solo los de un usuario), los más nuevos primero.
// Los segundos se calculan en MySQL para no depender de la zona horaria de PHP.
function obtener_posts(PDO $pdo, $usuarioId = null) {
    $sql = "SELECT v.id, v.texto, v.autor, v.autor_avatar, v.usuario_id, v.total_likes, v.total_comentarios,
                   TIMESTAMPDIFF(SECOND, v.creado_en, NOW()) AS segundos,
                   DATE_FORMAT(v.creado_en, '%d/%m/%Y') AS fecha
            FROM vista_posts v";
    $params = [];

    if ($usuarioId !== null) {
        $sql .= ' WHERE v.usuario_id = ?';
        $params[] = $usuarioId;
    }

    $sql .= ' ORDER BY v.creado_en DESC, v.id DESC LIMIT 50';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

// [id_del_post => posición, ...] de los posts que este usuario ya likeó.
function ids_con_like(PDO $pdo, $usuarioId) {
    $stmt = $pdo->prepare('SELECT post_id FROM likes WHERE usuario_id = ?');
    $stmt->execute([$usuarioId]);
    return array_flip($stmt->fetchAll(PDO::FETCH_COLUMN));
}

function ids_con_repost(PDO $pdo, int $usuarioId): array {
    $stmt = $pdo->prepare('SELECT post_id FROM reposts WHERE usuario_id = ?');
    $stmt->execute([$usuarioId]);
    $ids = [];
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $postId) {
        $ids[(int) $postId] = true;
    }
    return $ids;
}

function obtener_populares(PDO $pdo) {
    $stmt = $pdo->query(
        'SELECT id, texto, autor, total_likes FROM vista_posts
         WHERE total_likes > 0
         ORDER BY total_likes DESC, creado_en DESC LIMIT 3'
    );
    return $stmt->fetchAll();
}

// Un post. El botón de like lleva data-id para que el JS sepa qué post es.
function render_post($p, $meGusta) {
    $id      = (int) $p['id'];
    $autorId = (int) $p['usuario_id'];
    $activo  = isset($meGusta[$id]) ? ' activo' : '';
    $autor   = e($p['autor']);
    $tiempo  = e(tiempo_relativo((int) $p['segundos'], $p['fecha']));
    $texto   = nl2br(e($p['texto']));
    $likes   = (int) $p['total_likes'];
    $coment  = (int) $p['total_comentarios'];
    $avatarRaw = $p['autor_avatar'] ?: "img/jose_torres.jpg";
    $avatarUrl = e($avatarRaw);

    echo <<<HTML
                <article class="post">
                    <img class="avatar" src="{$avatarUrl}" alt="{$autor}" width="40" height="40">
                    <div class="post-cuerpo">
                        <div class="post-datos">
                            <span class="nombre"><a href="backend/perfil.php?id={$autorId}">{$autor}</a></span>
                            <span class="usuario">@{$autor}</span>
                            <span class="tiempo">· {$tiempo}</span>
                        </div>
                        <p class="post-texto">{$texto}</p>
                        <div class="post-botones">
                            <button type="button" class="boton-accion">💬 {$coment}</button>
                            <button type="button" class="boton-accion">🔁</button>
                            <button type="button" class="boton-accion boton-like{$activo}" data-id="{$id}">❤️ <span class="numero-likes">{$likes}</span></button>
                        </div>
                    </div>
                </article>

HTML;
}