<?php
/* ==========================================================
   POST_ITEM.PHP - Funciones compartidas de posts y notificaciones
   ========================================================== */

function obtener_posts(PDO $pdo, $usuarioId = null) {
    $sql = "SELECT v.id, v.texto, v.autor, v.autor_avatar, v.usuario_id, v.total_likes, v.total_comentarios,
                   (SELECT COUNT(*) FROM reposts r WHERE r.post_id = v.id) AS total_reposts,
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

// Registra notificación evitando auto-notificarse
function crear_notificacion(PDO $pdo, int $usuarioId, int $actorId, string $tipo, ?int $postId = null): void {
    if ($usuarioId <= 0 || $actorId <= 0 || $usuarioId === $actorId) {
        return;
    }

    $stmt = $pdo->prepare(
        'INSERT INTO notificaciones (usuario_id, actor_id, tipo, post_id) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$usuarioId, $actorId, $tipo, $postId]);
}

// Extrae menciones @usuario únicas de un texto y notifica a los usuarios existentes
function notificar_menciones(PDO $pdo, string $texto, int $actorId, ?int $postId = null): void {
    if (!preg_match_all('/@([a-zA-Z0-9_]{3,30})/u', $texto, $coincidencias)) {
        return;
    }

    $mencionados = array_unique($coincidencias[1]);
    if (empty($mencionados)) {
        return;
    }

    $placeholders = implode(',', array_fill(0, count($mencionados), '?'));
    $stmt = $pdo->prepare("SELECT id FROM usuarios WHERE usuario IN ($placeholders)");
    $stmt->execute(array_values($mencionados));

    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $destinatarioId) {
        crear_notificacion($pdo, (int) $destinatarioId, $actorId, 'mencion', $postId);
    }
}

function render_post($p, $meGusta) {
    $id      = (int) $p['id'];
    $autorId = (int) $p['usuario_id'];
    $activo  = isset($meGusta[$id]) ? ' activo' : '';
    $autor   = e($p['autor']);
    $tiempo  = e(tiempo_relativo((int) $p['segundos'], $p['fecha']));
    $texto   = nl2br(e($p['texto']));
    $likes   = (int) $p['total_likes'];
    $coment  = (int) $p['total_comentarios'];
    $reposts = (int) ($p['total_reposts'] ?? 0);
    $avatarRaw = $p['autor_avatar'] ?: 'img/jose_torres.jpg';
    $avatarUrl = e($avatarRaw);

    echo <<<HTML
                <article class="post" data-post-id="{$id}">
                    <img class="avatar" src="{$avatarUrl}" alt="{$autor}" width="40" height="40">
                    <div class="post-cuerpo">
                        <div class="post-datos">
                            <span class="nombre"><a href="tikrayperfil.html?id={$autorId}">{$autor}</a></span>
                            <span class="usuario">@{$autor}</span>
                            <span class="tiempo">· {$tiempo}</span>
                        </div>
                        <p class="post-texto">{$texto}</p>
                        <div class="post-botones">
                            <button type="button" class="boton-accion boton-comentar" data-id="{$id}">💬 <span class="numero-comentarios">{$coment}</span></button>
                            <button type="button" class="boton-accion boton-repost" data-id="{$id}">🔁 <span class="numero-reposts">{$reposts}</span></button>
                            <button type="button" class="boton-accion boton-like{$activo}" data-id="{$id}">❤️ <span class="numero-likes">{$likes}</span></button>
                        </div>
                    </div>
                </article>

HTML;
}