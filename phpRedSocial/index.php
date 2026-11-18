<?php
/* ==========================================================
   INDEX.PHP - Página principal (feed) hecha con la base de datos
   Se abre como tikrayprinc.html gracias al .htaccess, que es
   la página a la que login.js manda después de iniciar sesión.
   ========================================================== */

require_once __DIR__ . '/plantilla.php';

$usuarioId = exigir_sesion_pagina();      // sin sesión -> iniciosesion.html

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

pagina_inicio('Inicio - Tikray');
?>
    <main class="feed">
        <h2 class="feed-titulo">Inicio</h2>

        <!-- Escribir un post nuevo (lo maneja js/feed.js -> procesar_post.php) -->
        <section class="nuevo-post">
            <div class="avatar"></div>
            <form class="form-post" id="form-post">
                <textarea id="caja-texto" rows="3" maxlength="280" placeholder="¿Qué está pasando?"></textarea>
                <p class="error-post oculto" id="error-post"></p>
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
    echo '            <p class="vacio">Todavía no hay publicaciones. ¡Escribe la primera!</p>' . "\n";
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
