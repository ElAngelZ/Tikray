<?php
/* ==========================================================
   PLANTILLA.PHP - Piezas de HTML que comparten index.php y perfil.php
   Usa las MISMAS clases de css/principal.css (no se modifica).
   ========================================================== */

require_once __DIR__ . '/conexion.php';

// Escapa texto antes de ponerlo en HTML (evita que alguien meta <script> en un post)
function e($texto) {
    return htmlspecialchars((string) $texto, ENT_QUOTES, 'UTF-8');
}

// Ruta web de la raíz del proyecto, ej. "/" o "/tikray/".
// Sirve para que css/, js/ y los .html se encuentren aunque la página
// se abra desde phpRedSocial/ o desde tikrayprinc.html (reescrito).
function raiz_url() {
    $carpeta = str_replace('\\', '/', dirname(dirname($_SERVER['SCRIPT_NAME'])));
    return rtrim($carpeta, '/') . '/';
}

// Para páginas completas: si no hay sesión, manda al login.
function exigir_sesion_pagina() {
    iniciar_sesion();
    if (empty($_SESSION['usuario_id'])) {
        header('Location: ' . raiz_url() . 'iniciosesion.html');
        exit;
    }
    return (int) $_SESSION['usuario_id'];
}

// "ahora", "5 min", "3 h", "2 d" o la fecha si es más viejo.
function tiempo_relativo($segundos, $fecha) {
    if ($segundos < 60)     return 'ahora';
    if ($segundos < 3600)   return floor($segundos / 60) . ' min';
    if ($segundos < 86400)  return floor($segundos / 3600) . ' h';
    if ($segundos < 604800) return floor($segundos / 86400) . ' d';
    return $fecha;
}


/* ---------- Consultas ---------- */

// Posts desde la vista vista_posts (todos, o solo los de un usuario).
// Los segundos se calculan en MySQL para no depender de la zona horaria de PHP.
function obtener_posts(PDO $pdo, $usuarioId = null) {
    $sql = "SELECT v.id, v.texto, v.autor, v.usuario_id, v.total_likes, v.total_comentarios,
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

// Ids de los posts a los que YA les dio like este usuario: [id => 0, id => 1, ...]
function ids_con_like(PDO $pdo, $usuarioId) {
    $stmt = $pdo->prepare('SELECT post_id FROM likes WHERE usuario_id = ?');
    $stmt->execute([$usuarioId]);
    return array_flip($stmt->fetchAll(PDO::FETCH_COLUMN));
}

// Los 3 posts con más likes (para la columna derecha).
function obtener_populares(PDO $pdo) {
    $stmt = $pdo->query(
        'SELECT id, texto, autor, total_likes FROM vista_posts
         WHERE total_likes > 0
         ORDER BY total_likes DESC, creado_en DESC LIMIT 3'
    );
    return $stmt->fetchAll();
}


/* ---------- Dibujar HTML ---------- */

// Abre la página: <head>, el contenedor de 3 columnas y el menú izquierdo.
function pagina_inicio($titulo) {
    $raiz   = e(raiz_url());
    $titulo = e($titulo);
    $usuarioActual = e($_SESSION['usuario'] ?? '');
    echo <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="{$raiz}">
    <title>{$titulo}</title>
    <link rel="stylesheet" href="css/principal.css">
    <link rel="stylesheet" href="css/perfil.css">
</head>
<body>
<div class="contenedor">

    <nav class="menu">
        <h1 class="logo">Tikray</h1>
        <ul class="menu-lista">
            <li><a href="tikrayprinc.html" class="menu-link">Inicio</a></li>
            <li><a href="tikray-search.html" class="menu-link">Explorar</a></li>
            <li><a href="tikraynoti.html" class="menu-link">Notificaciones</a></li>
            <li><a href="phpRedSocial/perfil.php" class="menu-link">Perfil</a></li>
            <li><a href="phpRedSocial/logout.php" class="menu-link">Salir (@{$usuarioActual})</a></li>
        </ul>
        <button type="button" class="boton-postear" id="boton-postear">Postear</button>
    </nav>

HTML;
}

// Cierra el contenedor y carga el JavaScript nuevo (js/feed.js).
function pagina_fin() {
    echo "\n</div>\n<script src=\"js/feed.js\"></script>\n</body>\n</html>\n";
}

// Un post (misma estructura que crearPost() de principal.js).
function render_post($p, $meGusta) {
    $id      = (int) $p['id'];
    $autorId = (int) $p['usuario_id'];
    $activo  = isset($meGusta[$id]) ? ' activo' : '';
    $autor   = e($p['autor']);
    $tiempo  = e(tiempo_relativo((int) $p['segundos'], $p['fecha']));
    $texto   = nl2br(e($p['texto']));
    $likes   = (int) $p['total_likes'];
    $coment  = (int) $p['total_comentarios'];

    echo <<<HTML
        <article class="post">
            <div class="avatar"></div>
            <div class="post-cuerpo">
                <div class="post-datos">
                    <span class="nombre"><a href="phpRedSocial/perfil.php?id={$autorId}">{$autor}</a></span>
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

// Columna derecha: buscador y "Más gustados".
function render_lateral($populares) {
    ?>
    <aside class="lateral">
        <input type="text" class="buscador" id="buscador" placeholder="Buscar en la red...">

        <div class="tendencias">
            <h3>Más gustados</h3>
            <?php if (!$populares): ?>
                <div class="tendencia"><small>Todavía no hay me gusta</small></div>
            <?php endif; ?>
            <?php foreach ($populares as $p): ?>
                <div class="tendencia">
                    <small>@<?= e($p['autor']) ?> · <?= (int) $p['total_likes'] ?> me gusta</small>
                    <p><?= e(mb_strimwidth($p['texto'], 0, 50, '…')) ?></p>
                </div>
            <?php endforeach; ?>
        </div>
    </aside>
    <?php
}
