<?php
require 'conexion.php';
requerir_login();

$idPerfil = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($idPerfil === null || $idPerfil === false) {
    $idPerfil = $_SESSION['usuario_id'];
}

$stmt = $pdo->prepare('SELECT u.*,
    (SELECT COUNT(*) FROM seguidores WHERE seguido_id = u.id) as seguidores_count,
    (SELECT COUNT(*) FROM seguidores WHERE seguidor_id = u.id) as siguiendo_count
    FROM usuarios u WHERE u.id = :id');
$stmt->execute([':id' => $idPerfil]);
$perfil = $stmt->fetch();

if (!$perfil) {
    http_response_code(404);
    exit('Ese usuario no existe. <a href="index.php">Volver al inicio</a>');
}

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

$stmt = $pdo->prepare('SELECT 1 FROM seguidores WHERE seguidor_id = :yo AND seguido_id = :id');
$stmt->execute([':yo' => $_SESSION['usuario_id'], ':id' => $idPerfil]);
$yaSigo = (bool) $stmt->fetchColumn();

$esMiPerfil = ($idPerfil === $_SESSION['usuario_id']);
?>
<!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf" content="<?= e(csrf_token()) ?>">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <title>@<?= e($perfil['usuario']) ?> - Tikray</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'><rect fill='%230d6efd' width='32' height='32' rx='6'/><path fill='white' d='M16 8v16M8 16h16' stroke='white' stroke-width='3' stroke-linecap='round'/></svg>">
</head>
<body>
    <a href="#main" class="skip-link">Saltar al contenido principal</a>

    <!-- Navigation -->
    <nav class="nav" role="navigation" aria-label="Principal">
        <a href="index.php" class="nav-brand" aria-label="Tikray Inicio">
            <span class="nav-brand-mark" aria-hidden="true">T</span>
            <span>Tikray</span>
        </a>

        <div class="nav-links">
            <a href="index.php" class="nav-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                <span>Inicio</span>
            </a>
            <a href="../tikray-search.html" class="nav-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                <span>Explorar</span>
            </a>
            <a href="../tikraynoti.html" class="nav-link">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                <span>Notificaciones</span>
            </a>
            <a href="perfil.php" class="nav-link active" aria-current="page">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                <span>Perfil</span>
            </a>
        </div>

        <div class="nav-actions">
            <button class="theme-toggle" id="theme-toggle" aria-label="Cambiar tema" type="button">
                <svg class="moon-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/></svg>
                <svg class="sun-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="5"/><path d="M12 1v2M12 21v2M4.22 4.22l1.42 1.42M18.36 18.36l1.42 1.42M1 12h2M21 12h2M4.22 19.78l1.42-1.42M18.36 5.64l1.42-1.42"/></svg>
            </button>

            <div class="nav-user">
                <img src="../<?= e($_SESSION['avatar_url'] ?? 'img/avatar.png') ?>" alt="" class="nav-avatar" aria-hidden="true">
                <span class="nav-username">@<?= e($_SESSION['usuario']) ?></span>
            </div>
            <a href="logout.php" class="auth-btn auth-btn-secondary" style="padding: 8px 14px; font-size: 0.875rem;">Salir</a>
        </div>
    </nav>

    <main id="main" class="main profile-page" role="main">
        <header class="profile-header">
            <div class="profile-cover" aria-hidden="true"></div>
            <div class="profile-header-content">
                <img src="../<?= e($perfil['avatar_url'] ?? 'img/avatar.png') ?>" alt="" class="profile-avatar" aria-hidden="true">
                <div class="profile-name-row">
                    <h1 class="profile-name">@<?= e($perfil['usuario']) ?><?= $esMiPerfil ? ' (tú)' : '' ?></h1>
                    <?php if ($esMiPerfil): ?>
                        <svg class="profile-verified" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>
                    <?php endif; ?>
                </div>
                <p class="profile-handle">@<?= e($perfil['usuario']) ?></p>
                <?php if (!empty($perfil['bio'] ?? '')): ?>
                    <p class="profile-bio"><?= e($perfil['bio']) ?></p>
                <?php endif; ?>
                <div class="profile-stats">
                    <a href="#" class="profile-stat">
                        <span class="profile-stat-value"><?= count($posts) ?></span>
                        <span class="profile-stat-label">Posts</span>
                    </a>
                    <a href="#" class="profile-stat">
                        <span class="profile-stat-value"><?= (int) $perfil['seguidores_count'] ?></span>
                        <span class="profile-stat-label">Seguidores</span>
                    </a>
                    <a href="#" class="profile-stat">
                        <span class="profile-stat-value"><?= (int) $perfil['siguiendo_count'] ?></span>
                        <span class="profile-stat-label">Siguiendo</span>
                    </a>
                </div>
                <div class="profile-actions">
                    <?php if ($esMiPerfil): ?>
                        <a href="#" class="profile-action-btn primary">Editar perfil</a>
                        <a href="#" class="profile-action-btn secondary">Compartir perfil</a>
                    <?php else: ?>
                        <button class="profile-action-btn<?= $yaSigo ? ' following' : '' ?> primary" id="btn-seguir" data-user-id="<?= $idPerfil ?>" type="button">
                            <?= $yaSigo ? 'Siguiendo' : 'Seguir' ?>
                        </button>
                        <button class="profile-action-btn secondary" type="button">Compartir</button>
                    <?php endif; ?>
                </div>
            </div>
        </header>

        <nav class="profile-tabs" role="tablist" aria-label="Secciones del perfil">
            <button class="profile-tab active" role="tab" aria-selected="true">Posts</button>
            <button class="profile-tab" role="tab" aria-selected="false">Respuestas</button>
            <button class="profile-tab" role="tab" aria-selected="false">Media</button>
            <button class="profile-tab" role="tab" aria-selected="false">Me gusta</button>
        </nav>

        <section class="posts-list" id="lista-posts" aria-label="Publicaciones de @<?= e($perfil['usuario']) ?>">
            <?php if (count($posts) === 0): ?>
                <div class="empty-state" role="status">
                    <svg class="empty-state-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                    <h2 class="empty-state-title"><?= $esMiPerfil ? 'No has publicado aún' : 'Este usuario no ha publicado' ?></h2>
                    <p class="empty-state-text"><?= $esMiPerfil ? '¡Comparte tu primer post!' : 'Cuando lo haga, aparecerá aquí.' ?></p>
                    <?php if ($esMiPerfil): ?>
                        <button class="auth-btn auth-btn-primary" onclick="window.location.href='index.php'">Escribir post</button>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <?php include 'post_item.php'; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </section>
    </main>

    <script>
    const themeToggle = document.getElementById('theme-toggle');
    const savedTheme = localStorage.getItem('theme');
    if (savedTheme) {
        document.documentElement.setAttribute('data-theme', savedTheme);
    }
    themeToggle.addEventListener('click', () => {
        const current = document.documentElement.getAttribute('data-theme');
        const next = current === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        localStorage.setItem('theme', next);
    });

    // Follow button
    const btnSeguir = document.getElementById('btn-seguir');
    if (btnSeguir) {
        btnSeguir.addEventListener('click', async () => {
            const userId = btnSeguir.dataset.userId;
            const csrfToken = document.querySelector('meta[name="csrf"]').content;
            const following = btnSeguir.classList.contains('following');
            try {
                const res = await fetch('seguir.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ seguido_id: parseInt(userId), accion: following ? 'dejar' : 'seguir', csrf: csrfToken })
                });
                const data = await res.json();
                if (data.ok) {
                    btnSeguir.classList.toggle('following');
                    btnSeguir.textContent = data.siguiendo ? 'Siguiendo' : 'Seguir';
                }
            } catch (err) { console.error(err); }
        });
    }
    </script>
</body>
</html>