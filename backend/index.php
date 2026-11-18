<?php
/* ==========================================================
   INDEX.PHP - Página principal (feed) leída de la base de datos
   Mismo HTML, ids y clases que tikrayprinc.html, para que
   css/principal.css y js/principal.js funcionen igual.
   ========================================================== */

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/menu.php';
require_once __DIR__ . '/post_item.php';

$usuarioId = exigir_sesion_pagina();              // sin sesión -> iniciosesion.html

try {
    $pdo       = conectar();
    $posts     = obtener_posts($pdo);
    $meGusta   = ids_con_like($pdo, $usuarioId);
    $populares = obtener_populares($pdo);
} catch (Throwable $e) {
    error_log('Tikray index.php: ' . $e->getMessage());
    http_response_code(500);
    echo 'Error del servidor. Intenta más tarde.';
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Esta página vive en backend/: base hace que css/, js/ y los .html se encuentren -->
    <base href="<?= e(raiz_url()) ?>">
    <title>Tikray - Inicio</title>
    <link rel="stylesheet" href="css/principal.css">
</head>
<body>

    <!-- Contenedor de las 3 columnas -->
    <div class="contenedor">

        <!-- COLUMNA IZQUIERDA: menú -->
<?php render_menu(); ?>

        <!-- COLUMNA CENTRAL: feed -->
        <main class="feed">

            <h2 class="feed-titulo">Inicio</h2>

            <!-- Escribir un post nuevo (campos con name para enviarlos a procesar_post.php) -->
            <section class="nuevo-post">
                <div class="avatar"></div>
                <form class="form-post" id="form-post" action="backend/procesar_post.php" method="post">
                    <textarea id="caja-texto" name="texto" placeholder="¿Qué está pasando?" rows="3" maxlength="280"></textarea>
                    <div class="form-post-abajo">
                        <span class="contador" id="contador">280</span>
                        <button type="submit" class="boton-publicar" id="boton-publicar" disabled>Publicar</button>
                    </div>
                </form>
            </section>

            <!-- Lista de posts: vienen de vista_posts -->
            <div id="lista-posts">
<?php
if (!$posts) {
    echo '                <p class="post-texto" style="padding:20px">Todavía no hay publicaciones.</p>' . "\n";
}
foreach ($posts as $p) {
    render_post($p, $meGusta);
}
?>
            </div>
        </main>

        <!-- COLUMNA DERECHA: buscador y los posts más gustados -->
        <aside class="lateral">
            <input type="text" class="buscador" id="buscador" placeholder="Buscar en la red...">
            <button type="button" class="modo_oscuro">Modo oscuro</button>
            <div class="tendencias">
                <h3>Más gustados</h3>
<?php if (!$populares): ?>
                <div class="tendencia"><small>Todavía no hay me gusta</small></div>
<?php endif; ?>
<?php foreach ($populares as $pop): ?>
                <div class="tendencia">
                    <small>@<?= e($pop['autor']) ?> · <?= (int) $pop['total_likes'] ?> me gusta</small>
                    <p><?= e(mb_strimwidth($pop['texto'], 0, 50, '…')) ?></p>
                </div>
<?php endforeach; ?>
            </div>
        </aside>

    </div>

    <script src="js/principal.js"></script>
</body>

<footer class="equipo">
    <p>Integrantes del equipo:</p>
    <p>Delgado Trujillo Miguel Angel</p>
    <p>Flores Huerta Christopher Diego</p>
    <p>Guzman Cardenas Angel Zabdiel</p>
    <p>Magdaleno Gonzalez Cristopher Jovanni</p>
    <p>Orduña Barrera Danlli Gerardo</p>
</footer>
</html>