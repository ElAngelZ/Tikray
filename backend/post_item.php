<article class="post">
    <img src="../<?= e($post['avatar_url'] ?: 'img/avatar.png') ?>" alt="Avatar" class="avatar">
    <div class="post-cuerpo">
        <div class="post-datos">
            <a class="nombre" href="perfil.php?id=<?= (int) $post['autor_id'] ?>"><?= e($post['autor']) ?></a>
            <span class="tiempo">· <?= e(date('d/m/Y H:i', strtotime($post['creado_en']))) ?></span>
        </div>
        <p class="post-texto"><?= e($post['texto']) ?></p>
        <div class="post-botones">
            <button type="button" class="boton-accion">💬 <?= (int) $post['total_comentarios'] ?></button>
            <button type="button" class="boton-accion">🔁</button>
            <button type="button"
                    class="boton-accion boton-like<?= $post['yo_di_like'] ? ' activo' : '' ?>"
                    data-post-id="<?= (int) $post['id'] ?>">❤️ <span class="numero-likes"><?= (int) $post['total_likes'] ?></span></button>
        </div>
    </div>
</article>