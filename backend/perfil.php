<?php
require 'conexion.php';
requerir_login();

// ¿De quién es el perfil? Si no viene ?id=, es el del usuario logueado
$idPerfil = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($idPerfil === null || $idPerfil === false) {
    $idPerfil = $_SESSION['usuario_id'];
}

// Datos del usuario del perfil
$stmt = $pdo->prepare('SELECT id, usuario, avatar_url, creado_en FROM usuarios WHERE id = :id');
$stmt->execute([':id' => $idPerfil]);
$perfil = $stmt->fetch();

if (!$perfil) {
    http_response_code(404);
    exit('Ese usuario no existe. <a href="index.php">Volver al inicio</a>');
}

// Solo los posts de ese usuario (mismo JOIN del feed + WHERE)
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
        WHERE p.usuario_id = :id
        ORDER BY p.creado_en DESC, p.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute([':yo' => $_SESSION['usuario_id'], ':id' => $idPerfil]);
$posts = $stmt->fetchAll();

// Contar seguidores
$stmt = $pdo->prepare('SELECT COUNT(*) FROM seguidores WHERE seguido_id = :id');
$stmt->execute([':id' => $idPerfil]);
$totalSeguidores = (int) $stmt->fetchColumn();

// Contar a quién sigue
$stmt = $pdo->prepare('SELECT COUNT(*) FROM seguidores WHERE seguidor_id = :id');
$stmt->execute([':id' => $idPerfil]);
$totalSiguiendo = (int) $stmt->fetchColumn();

// Verificar si el usuario actual sigue a este perfil
$stmt = $pdo->prepare('SELECT 1 FROM seguidores WHERE seguidor_id = :yo AND seguido_id = :id');
$stmt->execute([':yo' => $_SESSION['usuario_id'], ':id' => $idPerfil]);
$yaSigo = (bool) $stmt->fetchColumn();

$esMiPerfil = ($idPerfil === $_SESSION['usuario_id']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf" content="<?= e(csrf_token()) ?>">
    <title>@<?= e($perfil['usuario']) ?> - Tikray</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

    <div class="contenedor">

        <?php include 'menu.php'; ?>

        <main class="feed">
            <h2 class="feed-titulo">Perfil</h2>

            <section class="perfil-cabecera">
                <img src="../<?= e($perfil['avatar_url'] ?: 'img/avatar.png') ?>" alt="Avatar" class="avatar" style="width: 80px; height: 80px;">
                <div class="perfil-info">
                    <h3>@<?= e($perfil['usuario']) ?><?= $esMiPerfil ? ' (tú)' : '' ?></h3>
                    <p>Se unió el <?= e(date('d/m/Y', strtotime($perfil['creado_en']))) ?>
                       · <?= count($posts) ?> publicaciones
                       · <?= $totalSeguidores ?> seguidores
                       · <?= $totalSiguiendo ?> siguiendo</p>
                    <?php if (!$esMiPerfil): ?>
                        <button type="button" class="btn-seguir<?= $yaSigo ? ' siguiendo' : '' ?>" id="btn-seguir" data-user-id="<?= $idPerfil ?>">
                            <?= $yaSigo ? 'Siguiendo' : 'Seguir' ?>
                        </button>
                    <?php endif; ?>
                </div>
            </section>

            <div id="lista-posts">
                <?php if (count($posts) === 0): ?>
                    <p class="sin-posts">Este usuario aún no ha publicado nada.</p>
                <?php endif; ?>

                <?php foreach ($posts as $post): ?>
                    <?php include 'post_item.php'; ?>
                <?php endforeach; ?>
            </div>
        </main>

        <aside class="lateral">
            <input type="text" class="buscador" id="buscador" placeholder="Buscar en la red...">
        </aside>

    </div>

    <script src="../js/perfil.js"></script>
</body>
</html>