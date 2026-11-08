<?php
require 'conexion.php';
requerir_login();

// JOIN posts + usuarios: nombre del autor, texto y fecha de cada post
$sql = "SELECT p.id, p.texto, p.creado_en,
               u.id           AS autor_id,
               u.usuario      AS autor,
               u.avatar_url   AS avatar_url,
               (SELECT COUNT(*) FROM likes l       WHERE l.post_id = p.id) AS total_likes,
               (SELECT COUNT(*) FROM comentarios c WHERE c.post_id = p.id) AS total_comentarios,
               EXISTS (SELECT 1 FROM likes l2
                       WHERE l2.post_id = p.id AND l2.usuario_id = :yo)    AS yo_di_like
        FROM posts p
        JOIN usuarios u ON u.id = p.usuario_id
        ORDER BY p.creado_en DESC, p.id DESC
        LIMIT 50";

$stmt = $pdo->prepare($sql);
$stmt->execute([':yo' => $_SESSION['usuario_id']]);
$posts = $stmt->fetchAll();

// Mensaje de error de procesar_post.php (se muestra una sola vez)
$errorPost = $_SESSION['error_post'] ?? '';
unset($_SESSION['error_post']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf" content="<?= e(csrf_token()) ?>">
    <title>Tikray - Inicio</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <div class="contenedor">

        <?php include 'menu.php'; ?>

        <main class="feed">
            <h2 class="feed-titulo">Inicio</h2>

            <!-- Formulario para escribir un post nuevo -->
            <section class="nuevo-post">
                <img src="../<?= e($_SESSION['avatar_url'] ?? 'img/avatar.png') ?>" alt="Avatar" class="avatar">
                <form class="form-post" id="form-post" method="post" action="procesar_post.php">
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <textarea id="caja-texto" name="texto" placeholder="¿Qué está pasando?" rows="3" maxlength="280"></textarea>
                    <?php if ($errorPost !== ''): ?>
                        <p class="mensaje-post"><?= e($errorPost) ?></p>
                    <?php endif; ?>
                    <div class="form-post-abajo">
                        <span class="contador" id="contador">280</span>
                        <button type="submit" class="boton-publicar" id="boton-publicar" disabled>Publicar</button>
                    </div>
                </form>
            </section>

            <!-- Lista de posts que viene de la base de datos -->
            <div id="lista-posts">
                <?php if (count($posts) === 0): ?>
                    <p class="sin-posts">Aún no hay publicaciones. ¡Sé el primero!</p>
                <?php endif; ?>

                <?php foreach ($posts as $post): ?>
                    <?php include 'post_item.php'; ?>
                <?php endforeach; ?>
            </div>
        </main>

        <aside class="lateral">
            <input type="text" class="buscador" id="buscador" placeholder="Buscar en la red...">

            <div class="tendencias">
                <h3>Qué está pasando</h3>
                <div class="tendencia">
                    <small>Desarrollo Web · Tendencia</small>
                    <p>HTML y CSS</p>
                    <small>8.1K posts</small>
                </div>
            </div>
        </aside>

    </div>

    <script src="../js/principal.js"></script>
</body>
</html>