/* ==========================================================
   PERFIL.JS - Lógica de perfil, seguir, avatar y pestañas
   Archivo HTML: tikrayperfil.html
   ========================================================== */

(function () {
    const params = new URLSearchParams(window.location.search);
    const idParam = params.get('id');

    const imgAvatar = document.querySelector('.avatar-perfil');
    const inputAvatar = document.getElementById('inputAvatar');
    const btnCambiarAvatar = document.getElementById('btnCambiarAvatar');
    const nombrePerfil = document.querySelector('.nombre-perfil');
    const usuarioPerfil = document.querySelector('.usuario-perfil');
    const bioPerfil = document.querySelector('.bio-perfil');
    const contSeguidos = document.querySelector('#contador-seguidos strong');
    const contSeguidores = document.querySelector('#contador-seguidores strong');
    const btnSeguir = document.getElementById('btnSeguir');

    const tabPublicaciones = document.querySelector('.publicaciones');
    const tabCompartidos = document.querySelector('.compartidos');
    const tabMeGusta = document.querySelector('.me_gusta');

    const contPublicaciones = document.querySelector('.publicaciones_cont');
    const contCompartidos = document.querySelector('.compartidos_cont');
    const contMeGusta = document.querySelector('.me_gusta_cont');
    const buscador = document.getElementById('buscador');

    let perfilActualId = null;

    function crearPostPerfil(p) {
        const art = document.createElement('article');
        art.className = 'post';
        art.dataset.postId = p.id;

        art.innerHTML = `
            <img class="avatar" alt="" width="40" height="40">
            <div class="post-cuerpo">
                <div class="post-datos">
                    <span class="nombre"></span>
                    <span class="usuario"></span>
                    <span class="tiempo"></span>
                </div>
                <p class="post-texto"></p>
                <div class="post-botones">
                    <span class="boton-accion">💬 ${Number(p.total_comentarios ?? 0)}</span>
                    <button type="button" class="boton-accion boton-repost${p.reposted ? ' activo' : ''}" data-id="${p.id}">🔁 <span class="numero-reposts">${Number(p.total_reposts ?? 0)}</span></button>
                    <button type="button" class="boton-accion boton-like${p.liked ? ' activo' : ''}" data-id="${p.id}">❤️ <span class="numero-likes">${Number(p.total_likes ?? 0)}</span></button>
                </div>
            </div>
        `;

        const img = art.querySelector('.avatar');
        img.src = p.avatar || 'img/jose_torres.jpg';
        img.alt = p.autor ? `Avatar de ${p.autor}` : 'Avatar';

        art.querySelector('.nombre').textContent = p.autor;
        art.querySelector('.usuario').textContent = `@${p.autor}`;
        art.querySelector('.tiempo').textContent = `· ${p.tiempo || 'ahora'}`;
        art.querySelector('.post-texto').textContent = p.texto;

        return art;
    }

    function pintarListaPosts(contenedor, lista, mensajeVacio) {
        if (!contenedor) return;
        contenedor.innerHTML = '';

        if (!Array.isArray(lista) || lista.length === 0) {
            const p = document.createElement('p');
            p.className = 'post-texto';
            p.style.padding = '16px';
            p.style.color = 'var(--texto-suave)';
            p.textContent = mensajeVacio;
            contenedor.appendChild(p);
            return;
        }

        lista.forEach(function (post) {
            contenedor.appendChild(crearPostPerfil(post));
        });
    }

    function activarPestana(pestana) {
        if (contPublicaciones) contPublicaciones.classList.toggle('oculto', pestana !== 'publicaciones');
        if (contCompartidos) contCompartidos.classList.toggle('oculto', pestana !== 'compartidos');
        if (contMeGusta) contMeGusta.classList.toggle('oculto', pestana !== 'likes');

        if (tabPublicaciones) tabPublicaciones.classList.toggle('activo', pestana === 'publicaciones');
        if (tabCompartidos) tabCompartidos.classList.toggle('activo', pestana === 'compartidos');
        if (tabMeGusta) tabMeGusta.classList.toggle('activo', pestana === 'likes');
    }

    async function cargarPerfil() {
        const url = idParam
            ? `backend/perfil.php?id=${encodeURIComponent(idParam)}`
            : 'backend/perfil.php';

        try {
            const res = await fetch(url);
            if (res.status === 401) {
                window.location.replace('iniciosesion.html');
                return;
            }

            const datos = await res.json();
            if (!res.ok || !datos.success) return;

            const info = datos.perfil;
            perfilActualId = info.id;

            if (imgAvatar) {
                imgAvatar.src = info.avatar || 'img/jose_torres.jpg';
                imgAvatar.alt = `Avatar de ${info.usuario}`;
            }
            if (nombrePerfil) nombrePerfil.textContent = info.usuario;
            if (usuarioPerfil) usuarioPerfil.textContent = `@${info.usuario}`;
            if (bioPerfil) bioPerfil.textContent = `Miembro desde ${info.desde} · ${info.total_posts} publicaciones · ${info.likes_recibidos} likes recibidos`;

            if (contSeguidos) contSeguidos.textContent = Number(info.total_seguidos ?? 0);
            if (contSeguidores) contSeguidores.textContent = Number(info.total_seguidores ?? 0);

            if (btnCambiarAvatar) {
                btnCambiarAvatar.classList.toggle('oculto', !datos.es_mio);
            }

            if (btnSeguir) {
                if (datos.es_mio) {
                    btnSeguir.classList.add('oculto');
                } else {
                    btnSeguir.classList.remove('oculto');
                    btnSeguir.textContent = datos.siguiendo ? 'Siguiendo' : 'Seguir';
                }
            }

            pintarListaPosts(contPublicaciones, datos.posts, 'Aún no hay publicaciones.');
            pintarListaPosts(contCompartidos, datos.reposts, 'Aún no hay publicaciones compartidas.');
            pintarListaPosts(contMeGusta, datos.likes, 'Aún no hay publicaciones con me gusta.');
            activarPestana('publicaciones');
        } catch (err) {
            console.error('Error al cargar el perfil:', err);
        }
    }

    if (btnSeguir) {
        btnSeguir.addEventListener('click', async function () {
            if (!perfilActualId) return;
            btnSeguir.disabled = true;
            try {
                const fd = new FormData();
                fd.append('usuario_id', perfilActualId);

                const res = await fetch('backend/seguir.php', {
                    method: 'POST',
                    body: fd
                });
                if (res.status === 401) {
                    window.location.replace('iniciosesion.html');
                    return;
                }
                const data = await res.json();
                if (!res.ok || !data.success) {
                    alert(data.message || 'No se pudo actualizar el seguimiento.');
                    return;
                }

                btnSeguir.textContent = data.siguiendo ? 'Siguiendo' : 'Seguir';
                if (contSeguidores && typeof data.total_seguidores !== 'undefined') {
                    contSeguidores.textContent = Number(data.total_seguidores);
                }
            } catch (err) {
                console.error('Error al seguir:', err);
            } finally {
                btnSeguir.disabled = false;
            }
        });
    }

    if (btnCambiarAvatar && inputAvatar) {
        btnCambiarAvatar.addEventListener('click', function () {
            inputAvatar.click();
        });

        inputAvatar.addEventListener('change', async function () {
            const archivo = inputAvatar.files && inputAvatar.files[0];
            if (!archivo) return;

            btnCambiarAvatar.disabled = true;
            try {
                const fd = new FormData();
                fd.append('avatar', archivo);

                const res = await fetch('backend/subir_avatar.php', {
                    method: 'POST',
                    body: fd
                });
                if (res.status === 401) {
                    window.location.replace('iniciosesion.html');
                    return;
                }
                const data = await res.json();
                if (!res.ok || !data.success) {
                    alert(data.message || 'No se pudo actualizar la foto.');
                    return;
                }

                if (imgAvatar && data.avatar) {
                    imgAvatar.src = `${data.avatar}?t=${Date.now()}`;
                }
            } catch (err) {
                console.error('Error al subir avatar:', err);
                alert('Error de conexión con el servidor.');
            } finally {
                btnCambiarAvatar.disabled = false;
                inputAvatar.value = '';
            }
        });
    }

    if (tabPublicaciones) tabPublicaciones.addEventListener('click', () => activarPestana('publicaciones'));
    if (tabCompartidos) tabCompartidos.addEventListener('click', () => activarPestana('compartidos'));
    if (tabMeGusta) tabMeGusta.addEventListener('click', () => activarPestana('likes'));

    if (buscador) {
        buscador.addEventListener('input', function () {
            const q = buscador.value.trim().toLowerCase();
            document.querySelectorAll('.publicaciones_cont .post, .compartidos_cont .post, .me_gusta_cont .post')
                .forEach(function (post) {
                    const texto = (post.querySelector('.post-texto')?.textContent || '').toLowerCase();
                    post.classList.toggle('oculto', q !== '' && !texto.includes(q));
                });
        });
    }

    cargarPerfil();
})();