<?php
/* ==========================================================
   PERFIL.PHP - Perfil de un usuario
   backend/perfil.php?id=3  -> perfil del usuario 3
   backend/perfil.php       -> tu propio perfil
   Usa las clases de tikrayperfil.html (perfil_principal,
   perfil-info, nombre-perfil...) más las del feed.
   ========================================================== */

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/menu.php';
require_once __DIR__ . '/post_item.php';

$miId = exigir_sesion_pagina();

// id de la URL; si no viene, el del usuario conectado
$id = filter_var($_GET['id'] ?? $miId, FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    $id = 0;
}

$perfil = false;
$posts = [];
$meGusta = [];
$totalPosts = 0;
$likesRecibidos = 0;

try {
    $pdo = conectar();

    $stmt = $pdo->prepare(
        "SELECT id, usuario, DATE_FORMAT(creado_en, '%d/%m/%Y') AS desde
         FROM usuarios WHERE id = ?"
    );
    $stmt->execute([$id]);
    $perfil = $stmt->fetch();

    if ($perfil) {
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
    }
} catch (Throwable $e) {
    error_log('Tikray perfil.php: ' . $e->getMessage());
    http_response_code(500);
    echo 'Error del servidor. Intenta más tarde.';
    exit;
}

if (!$perfil) {
    http_response_code(404);
}

$nombre = $perfil ? e($perfil['usuario']) : '';
$esMio  = ($id === $miId);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <base href="<?= e(raiz_url()) ?>">
    <title><?= $perfil ? '@' . $nombre . ' - Tikray' : 'Perfil - Tikray' ?></title>
    <link rel="stylesheet" href="css/principal.css">
</head>
<body>

    <div class="contenedor">

<?php render_menu(); ?>

        <main class="feed perfil_principal">

            <h2 class="feed-titulo titulo-perfil">Perfil</h2>

<?php if (!$perfil): ?>
            <p class="post-texto" style="padding:20px">Ese usuario no existe.</p>
<?php else: ?>
            <div class="perfil-info" style="padding:20px;border-bottom:1px solid var(--borde)">
                <div class="avatar avatar-perfil"></div>
                <h3 class="nombre-perfil"><?= $nombre ?><?= $esMio ? ' (tú)' : '' ?></h3>
                <p class="usuario-perfil">@<?= $nombre ?></p>
                <p class="bio-perfil usuario">Miembro desde <?= e($perfil['desde']) ?> ·
                    <?= $totalPosts ?> posts · <?= $likesRecibidos ?> me gusta recibidos</p>
            </div>

            <div id="lista-posts">
<?php
if (!$posts) {
    echo '                <p class="post-texto" style="padding:20px">Este usuario todavía no ha publicado nada.</p>' . "\n";
}
foreach ($posts as $p) {
    render_post($p, $meGusta);
}
?>
            </div>
<?php endif; ?>
        </main>

    </div>

</body>
</html>