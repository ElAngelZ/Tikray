<article class="post" data-post-id="<?= (int) $post['id'] ?>">
    <div class="post-header">
        <a href="perfil.php?id=<?= (int) $post['autor_id'] ?>" class="post-avatar-link" aria-label="Perfil de @<?= e($post['autor']) ?>">
            <img src="../<?= e($post['avatar_url'] ?: 'img/avatar.png') ?>" alt="" class="post-avatar" aria-hidden="true">
        </a>
        <div class="post-meta">
            <div class="post-author">
                <a href="perfil.php?id=<?= (int) $post['autor_id'] ?>" class="post-author-name">@<?= e($post['autor']) ?></a>
                <span class="post-author-handle">@<?= e($post['autor']) ?></span>
                <time class="post-time" datetime="<?= e($post['creado_en']) ?>"><?= e(date('d/m/Y H:i', strtotime($post['creado_en']))) ?></time>
            </div>
            <p class="post-content"><?= e($post['texto']) ?></p>
        </div>
    </div>
    <div class="post-actions">
        <button type="button" class="post-action" aria-label="Comentarios: <?= (int) $post['total_comentarios'] ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
            <span class="post-action-count"><?= (int) $post['total_comentarios'] ?></span>
        </button>
        <button type="button" class="post-action" aria-label="Repostear">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="1 4 1 10 7 10"/><polyline points="23 20 23 14 17 14"/><path d="M3 10a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4"/></svg>
            <span class="post-action-count">0</span>
        </button>
        <button type="button"
                class="post-action<?= $post['yo_di_like'] ? ' liked' : '' ?>"
                data-post-id="<?= (int) $post['id'] ?>"
                aria-label="<?= $post['yo_di_like'] ? 'Quitar like' : 'Dar like' ?>: <?= (int) $post['total_likes'] ?>">
            <svg viewBox="0 0 24 24" fill="<?= $post['yo_di_like'] ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
            <span class="post-action-count"><?= (int) $post['total_likes'] ?></span>
        </button>
    </div>
</article>