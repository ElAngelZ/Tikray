/* ==========================================================
   PERFIL.JS - Lógica de perfil, seguir, avatar, pestañas y acciones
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
    const contenedorTendenciasPerfil = document.querySelector('.tendencias');

    let perfilActualId = null;

    function crearElementoComentarioPerfil(com) {
        const item = document.createElement('div');
        item.className = 'comentario-item';
        item.style.cssText = 'display:flex;gap:8px;padding:8px 0;border-top:1px solid var(--borde);font-size:0.88rem;';

        const img = document.createElement('img');
        img.className = 'avatar';
        img.src = com.avatar || 'img/jose_torres.jpg';
        img.alt = com.autor ? `Avatar de ${com.autor}` : 'Avatar';
        img.width = 28;
        img.height = 28;
        img.style.cssText = 'width:28px;height:28px;';

        const cuerpo = document.createElement('div');
        cuerpo.style.flex = '1';

        const cabecera = document.createElement('div');
        cabecera.style.cssText = 'display:flex;gap:6px;margin-bottom:2px;';

        const autorSpan = document.createElement('strong');
        autorSpan.textContent = `@${com.autor || 'usuario'}`;

        const tiempoSpan = document.createElement('span');
        tiempoSpan.className = 'tiempo';
        tiempoSpan.textContent = `· ${com.tiempo || 'ahora'}`;

        const textoP = document.createElement('p');
        textoP.textContent = com.texto || '';
        textoP.style.margin = '0';

        cabecera.append(autorSpan, tiempoSpan);
        cuerpo.append(cabecera, textoP);
        item.append(img, cuerpo);
        return item;
    }

    function alternarComentariosPerfil(postEl, postId) {
        if (!postEl || !postId) return;

        let panel = postEl.querySelector('.panel-comentarios');
        if (panel) {
            panel.classList.toggle('oculto');
            if (!panel.classList.contains('oculto')) {
                const input = panel.querySelector('input[name="texto"]');
                if (input) input.focus();
            }
            return;
        }

        panel = document.createElement('div');
        panel.className = 'panel-comentarios';
        panel.style.marginTop = '10px';

        const listaCom = document.createElement('div');
        listaCom.className = 'lista-comentarios';
        listaCom.textContent = 'Cargando comentarios...';
        listaCom.style.cssText = 'font-size:0.85rem;color:var(--texto-suave);margin-bottom:8px;';

        const formCom = document.createElement('form');
        formCom.className = 'form-comentario';
        formCom.style.cssText = 'display:flex;gap:8px;margin-top:6px;';

        const inputCom = document.createElement('input');
        inputCom.type = 'text';
        inputCom.name = 'texto';
        inputCom.placeholder = 'Escribe una respuesta...';
        inputCom.maxLength = 280;
        inputCom.required = true;
        inputCom.style.cssText =
            'flex:1;padding:7px 12px;border-radius:999px;border:1px solid var(--borde);background:var(--foco);color:var(--texto);font-family:inherit;font-size:0.88rem;';

        const btnCom = document.createElement('button');
        btnCom.type = 'submit';
        btnCom.className = 'boton-publicar';
        btnCom.textContent = 'Responder';
        btnCom.style.padding = '6px 14px';

        formCom.append(inputCom, btnCom);
        panel.append(listaCom, formCom);
        postEl.querySelector('.post-cuerpo').appendChild(panel);

        fetch(`backend/cargar_comentarios.php?post_id=${encodeURIComponent(postId)}`)
            .then(function (res) {
                if (res.status === 401) {
                    window.location.replace('iniciosesion.html');
                    return null;
                }
                return res.json();
            })
            .then(function (datos) {
                if (!datos) return;
                listaCom.innerHTML = '';
                if (!datos.success || !datos.comentarios || datos.comentarios.length === 0) {
                    listaCom.textContent = 'Sin comentarios todavía.';
                    return;
                }
                datos.comentarios.forEach(function (c) {
                    listaCom.appendChild(crearElementoComentarioPerfil(c));
                });
            })
            .catch(function (err) {
                console.error('Error al cargar comentarios en perfil:', err);
                listaCom.textContent = 'No se pudieron cargar los comentarios.';
            });

        formCom.addEventListener('submit', async function (evento) {
            evento.preventDefault();
            const textoCom = inputCom.value.trim();
            if (!textoCom) return;

            btnCom.disabled = true;
            try {
                const fd = new FormData();
                fd.append('post_id', postId);
                fd.append('texto', textoCom);

                const res = await fetch('backend/procesar_comentario.php', {
                    method: 'POST',
                    body: fd
                });

                if (res.status === 401) {
                    window.location.replace('iniciosesion.html');
                    return;
                }

                const data = await res.json();
                if (!res.ok || !data.success) {
                    alert(data.message || 'No se pudo publicar el comentario.');
                    return;
                }

                if (listaCom.textContent === 'Sin comentarios todavía.' || listaCom.textContent === 'Cargando comentarios...') {
                    listaCom.innerHTML = '';
                }
                listaCom.appendChild(crearElementoComentarioPerfil(data.comentario));
                inputCom.value = '';

                if (typeof data.total_comentarios !== 'undefined') {
                    document.querySelectorAll(`.post[data-post-id="${postId}"] .numero-comentarios`)
                        .forEach(function (numEl) {
                            numEl.textContent = Number(data.total_comentarios);
                        });
                }
            } catch (err) {
                console.error('Error al enviar comentario en perfil:', err);
                alert('Error de conexión con el servidor.');
            } finally {
                btnCom.disabled = false;
            }
        });
    }

    function crearPostPerfil(p) {
        const art = document.createElement('article');
        art.className = 'post';
        art.dataset.postId = p.id;

        const activoLike = p.liked ? ' activo' : '';
        const activoRepost = p.reposted ? ' activo' : '';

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
                    <button type="button" class="boton-accion boton-comentar" data-id="${p.id}">💬 <span class="numero-comentarios">${Number(p.total_comentarios ?? 0)}</span></button>
                    <button type="button" class="boton-accion boton-repost${activoRepost}" data-id="${p.id}">🔁 <span class="numero-reposts">${Number(p.total_reposts ?? 0)}</span></button>
                    <button type="button" class="boton-accion boton-like${activoLike}" data-id="${p.id}">❤️ <span class="numero-likes">${Number(p.total_likes ?? 0)}</span></button>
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

    async function cargarTendenciasPerfil() {
        if (!contenedorTendenciasPerfil) return;

        try {
            const res = await fetch('backend/tendencias.php');
            if (!res.ok) return;
            const datos = await res.json();
            if (!datos.success || !Array.isArray(datos.tendencias)) return;

            const h3 = contenedorTendenciasPerfil.querySelector('h3');
            contenedorTendenciasPerfil.innerHTML = '';
            if (h3) contenedorTendenciasPerfil.appendChild(h3);

            datos.tendencias.forEach(function (t) {
                const item = document.createElement('div');
                item.className = 'tendencia';
                item.dataset.consulta = t.consulta || t.titulo;

                const smallCat = document.createElement('small');
                smallCat.textContent = t.categoria || 'Tendencia';

                const pTitulo = document.createElement('p');
                pTitulo.textContent = t.titulo;

                const smallTotal = document.createElement('small');
                smallTotal.textContent = t.total || '';

                item.append(smallCat, pTitulo, smallTotal);
                contenedorTendenciasPerfil.appendChild(item);
            });
        } catch (err) {
            console.error('Error al cargar tendencias en perfil:', err);
        }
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

    function manejarAccionPostPerfil(contenedor) {
        if (!contenedor) return;

        contenedor.addEventListener('click', async function (evento) {
            const botonComentar = evento.target.closest('.boton-comentar');
            if (botonComentar) {
                const postEl = botonComentar.closest('.post');
                const postId = botonComentar.dataset.id || postEl?.dataset.postId;
                alternarComentariosPerfil(postEl, postId);
                return;
            }

            const botonLike = evento.target.closest('.boton-like');
            if (botonLike && botonLike.dataset.id) {
                const postId = botonLike.dataset.id;
                botonLike.disabled = true;
                try {
                    const fd = new FormData();
                    fd.append('post_id', postId);

                    const res = await fetch('backend/dar_like.php', {
                        method: 'POST',
                        body: fd
                    });
                    if (res.status === 401) {
                        window.location.replace('iniciosesion.html');
                        return;
                    }
                    const data = await res.json();
                    if (res.ok && data.success) {
                        document.querySelectorAll(`.post[data-post-id="${postId}"] .boton-like`)
                            .forEach(function (btn) {
                                btn.classList.toggle('activo', Boolean(data.liked));
                                const num = btn.querySelector('.numero-likes');
                                if (num) num.textContent = Number(data.total_likes);
                            });
                    }
                } catch (err) {
                    console.error('Error al dar like en perfil:', err);
                } finally {
                    botonLike.disabled = false;
                }
                return;
            }

            const botonRepost = evento.target.closest('.boton-repost');
            if (botonRepost && botonRepost.dataset.id) {
                const postId = botonRepost.dataset.id;
                botonRepost.disabled = true;
                try {
                    const fd = new FormData();
                    fd.append('post_id', postId);

                    const res = await fetch('backend/repost.php', {
                        method: 'POST',
                        body: fd
                    });
                    if (res.status === 401) {
                        window.location.replace('iniciosesion.html');
                        return;
                    }
                    const data = await res.json();
                    if (res.ok && data.success) {
                        document.querySelectorAll(`.post[data-post-id="${postId}"] .boton-repost`)
                            .forEach(function (btn) {
                                btn.classList.toggle('activo', Boolean(data.reposted));
                                const num = btn.querySelector('.numero-reposts');
                                if (num) num.textContent = Number(data.total_reposts);
                            });
                    }
                } catch (err) {
                    console.error('Error al repostear en perfil:', err);
                } finally {
                    botonRepost.disabled = false;
                }
            }
        });
    }

    manejarAccionPostPerfil(contPublicaciones);
    manejarAccionPostPerfil(contCompartidos);
    manejarAccionPostPerfil(contMeGusta);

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

    if (contenedorTendenciasPerfil) {
    contenedorTendenciasPerfil.addEventListener('click', function (evento) {
        const item = evento.target.closest('.tendencia');
        if (!item) return;
        const consulta = item.dataset.consulta || item.querySelector('p')?.textContent || '';
        if (consulta.trim() !== '') {
            window.location.href = `tikray-search.html?q=${encodeURIComponent(consulta.trim())}`;
        }
    });
    }

    cargarTendenciasPerfil();
    cargarPerfil();
})();