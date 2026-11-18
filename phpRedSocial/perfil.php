<?php
/* ==========================================================
   PERFIL.PHP - Perfil de un usuario
   perfil.php?id=3  -> perfil del usuario 3
   perfil.php       -> tu propio perfil
   ========================================================== */

require_once __DIR__ . '/plantilla.php';

$miId = exigir_sesion_pagina();

// id de la URL; si no viene, el del usuario conectado
$id = filter_var($_GET['id'] ?? $miId, FILTER_VALIDATE_INT);
if ($id === false || $id < 1) {
    $id = 0;
}

try {
    $pdo = conectar();

    $stmt = $pdo->prepare(
        "SELECT id, usuario, DATE_FORMAT(creado_en, '%d/%m/%Y') AS desde
         FROM usuarios WHERE id = ?"
    );
    $stmt->execute([$id]);
    $perfil = $stmt->fetch();

    $populares = obtener_populares($pdo);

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
    pagina_inicio('Perfil - Tikray');
    echo '    <main class="feed"><h2 class="feed-titulo">Perfil</h2>'
       . '<p class="vacio">Ese usuario no existe.</p></main>' . "\n";
    render_lateral($populares);
    pagina_fin();
    exit;
}

$nombre = e($perfil['usuario']);
$esMio  = ($id === $miId);

pagina_inicio('@' . $perfil['usuario'] . ' - Tikray');
?>
    <main class="feed">
        <h2 class="feed-titulo">Perfil</h2>

        <section class="perfil-cabecera">
            <div class="avatar avatar-grande"></div>
            <div>
                <h3><?= $nombre ?><?= $esMio ? ' (tú)' : '' ?></h3>
                <p class="usuario">@<?= $nombre ?></p>
                <p class="perfil-datos">Miembro desde <?= e($perfil['desde']) ?></p>
                <p class="perfil-datos">
                    <strong><?= $totalPosts ?></strong> posts ·
                    <strong><?= $likesRecibidos ?></strong> me gusta recibidos
                </p>
            </div>
        </section>

        <div id="lista-posts">
<?php
if (!$posts) {
    echo '            <p class="vacio">Este usuario todavía no ha publicado nada.</p>' . "\n";
}
foreach ($posts as $p) {
    render_post($p, $meGusta);
}
?>
        </div>
    </main>

<?php
render_lateral($populares);
pagina_fin();
