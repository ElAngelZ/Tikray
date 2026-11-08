<?php
require 'conexion.php';
requerir_login();

// Posts del feed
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

$errorPost = $_SESSION['error_post'] ?? '';
unset($_SESSION['error_post']);

// Datos usuario actual para sidebar
$stmt = $pdo->prepare('SELECT u.*,
    (SELECT COUNT(*) FROM seguidores WHERE seguido_id = u.id) as seguidores_count,
    (SELECT COUNT(*) FROM seguidores WHERE seguidor_id = u.id) as siguiendo_count
    FROM usuarios u WHERE u.id = :id');
$stmt->execute([':id' => $_SESSION['usuario_id']]);
$userData = $stmt->fetch();
?>
<!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf" content="<?= e(csrf_token()) ?>">
    <meta name="page-type" content="software">
    <meta name="site-kind" content="software">
    <title>Tikray - Inicio</title>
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
            <a href="index.php" class="nav-link active" aria-current="page">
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
            <a href="perfil.php" class="nav-link">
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
                <img src="../<?= e($userData['avatar_url'] ?? 'img/avatar.png') ?>" alt="" class="nav-avatar" aria-hidden="true">
                <span class="nav-username">@<?= e($userData['usuario']) ?></span>
            </div>
            <a href="logout.php" class="auth-btn auth-btn-secondary" style="padding: 8px 14px; font-size: 0.875rem;">Salir</a>
        </div>
    </nav>

    <main id="main" class="main" role="main">
        <div class="app-layout">
            <!-- Left Sidebar -->
            <aside class="sidebar-left" aria-label="Navegación">
                <nav class="sidebar-nav">
                    <div class="nav-section">
                        <div class="nav-section-title">Menú</div>
                        <a href="index.php" class="nav-item active" aria-current="page">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>
                            <span>Inicio</span>
                        </a>
                        <a href="../tikray-search.html" class="nav-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                            <span>Explorar</span>
                        </a>
                        <a href="../tikraynoti.html" class="nav-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                            <span>Notificaciones</span>
                        </a>
                        <a href="perfil.php" class="nav-item">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                            <span>Perfil</span>
                        </a>
                    </div>
                    <button class="nav-post-btn" id="btn-postear" type="button">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                        <span>Postear</span>
                    </button>
                </nav>
            </aside>

            <!-- Center Feed -->
            <div class="feed">
                <header class="feed-header">
                    <h1 class="feed-title">Inicio</h1>
                </header>

                <!-- Composer -->
                <article class="composer" aria-label="Crear publicación">
                    <div class="composer-header">
                        <img src="../<?= e($userData['avatar_url'] ?? 'img/avatar.png') ?>" alt="" class="composer-avatar" aria-hidden="true">
                        <div class="composer-body">
                            <form class="composer-form" id="form-post" method="post" action="procesar_post.php">
                                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                <textarea class="composer-textarea" id="caja-texto" name="texto" placeholder="¿Qué está pasando?" maxlength="280" rows="3"></textarea>
                                <?php if ($errorPost !== ''): ?>
                                    <div class="auth-error" style="margin: 8px 0 0;"><?= e($errorPost) ?></div>
                                <?php endif; ?>
                                <div class="composer-footer">
                                    <span class="composer-char-count" id="contador">280</span>
                                    <button type="submit" class="composer-btn" id="boton-publicar" disabled>Publicar</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </article>

                <!-- Posts List -->
                <section class="posts-list" id="lista-posts" aria-label="Publicaciones">
                    <?php if (count($posts) === 0): ?>
                        <div class="empty-state" role="status">
                            <svg class="empty-state-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                            <h2 class="empty-state-title">No hay publicaciones aún</h2>
                            <p class="empty-state-text">Sé el primero en publicar algo. ¡Tu voz importa!</p>
                            <button class="auth-btn auth-btn-primary" onclick="document.getElementById('caja-texto').focus(); window.scrollTo({top: 0, behavior: 'smooth'})">Escribir primer post</button>
                        </div>
                    <?php else: ?>
                        <?php foreach ($posts as $post): ?>
                            <?php include 'post_item.php'; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </section>
            </div>

            <!-- Right Sidebar -->
            <aside class="sidebar-right" aria-label="Tendencias y sugerencias">
                <!-- Trends -->
                <div class="sidebar-card">
                    <header class="sidebar-card-header">
                        <h2 class="sidebar-card-title">Qué está pasando</h2>
                    </header>
                    <div class="sidebar-card-body">
                        <div class="trend-item" tabindex="0" role="button">
                            <div>
                                <span class="trend-category">Tecnología</span>
                                <div class="trend-name">#DesarrolloWeb</div>
                                <div class="trend-count">12.5K posts</div>
                            </div>
                        </div>
                        <div class="trend-item" tabindex="0" role="button">
                            <div>
                                <span class="trend-category">Videojuegos</span>
                                <div class="trend-name">#Fortnite</div>
                                <div class="trend-count">8.1K posts</div>
                            </div>
                        </div>
                        <div class="trend-item" tabindex="0" role="button">
                            <div>
                                <span class="trend-category">Programación</span>
                                <div class="trend-name">#JavaScript</div>
                                <div class="trend-count">5.2K posts</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Who to Follow -->
                <div class="sidebar-card">
                    <header class="sidebar-card-header">
                        <h2 class="sidebar-card-title">A quién seguir</h2>
                    </header>
                    <div class="sidebar-card-body">
                        <div class="follow-suggestion">
                            <img src="../img/alex.jpg" alt="" class="follow-avatar" aria-hidden="true">
                            <div class="follow-info">
                                <div class="follow-name">Alex syntec</div>
                                <div class="follow-handle">@bombiburubambao</div>
                            </div>
                            <button class="follow-btn" type="button" data-user-id="2">Seguir</button>
                        </div>
                        <div class="follow-suggestion">
                            <img src="../img/jose_torres.jpg" alt="" class="follow-avatar" aria-hidden="true">
                            <div class="follow-info">
                                <div class="follow-name">Joseph Towers</div>
                                <div class="follow-handle">@bembembereberebereyo</div>
                            </div>
                            <button class="follow-btn" type="button" data-user-id="1">Seguir</button>
                        </div>
                    </div>
                </div>
            </aside>
        </div>
    </main>

    <script src="../js/principal.js"></script>
    <script>
    // Theme toggle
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

    // Post button scroll to composer
    document.getElementById('btn-postear')?.addEventListener('click', () => {
        document.getElementById('caja-texto')?.focus();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    // Follow buttons (delegated)
    document.querySelectorAll('.follow-btn').forEach(btn => {
        btn.addEventListener('click', async (e) => {
            const userId = btn.dataset.userId;
            const csrfToken = document.querySelector('meta[name="csrf"]').content;
            const following = btn.classList.contains('following');
            try {
                const res = await fetch('seguir.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ seguido_id: parseInt(userId), accion: following ? 'dejar' : 'seguir', csrf: csrfToken })
                });
                const data = await res.json();
                if (data.ok) {
                    btn.classList.toggle('following');
                    btn.textContent = data.siguiendo ? 'Siguiendo' : 'Seguir';
                }
            } catch (err) { console.error(err); }
        });
    });
    </script>
</body>
</html>