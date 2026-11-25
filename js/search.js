/* ==========================================================
   SEARCH.JS - Búsqueda en Explorar conectada a backend/buscar.php
   Archivo HTML: tikray-search.html
   ========================================================== */

const formBusqueda = document.querySelector('.formulario-busqueda-central');
const inputBusqueda = document.getElementById('busqueda-principal');
const timelineResultados = document.querySelector('.timeline-resultados');
const widgetsDerecha = document.querySelectorAll('.barra-derecha .tarjeta-widget');

let temporizadorBusqueda = null;

function crearElementoComentarioSearch(com) {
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

function alternarComentariosSearch(postEl, postId) {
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
                listaCom.appendChild(crearElementoComentarioSearch(c));
            });
        })
        .catch(function (err) {
            console.error('Error al cargar comentarios:', err);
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
            listaCom.appendChild(crearElementoComentarioSearch(data.comentario));
            inputCom.value = '';

            const numEl = postEl.querySelector('.numero-comentarios');
            if (numEl && typeof data.total_comentarios !== 'undefined') {
                numEl.textContent = Number(data.total_comentarios);
            }
        } catch (err) {
            console.error('Error al enviar comentario:', err);
            alert('Error de conexión con el servidor.');
        } finally {
            btnCom.disabled = false;
        }
    });
}

function crearTarjetaUsuario(usuarioObj) {
    const card = document.createElement('div');
    card.className = 'resultado-usuario-card';

    card.innerHTML = `
        <img class="avatar" alt="" width="40" height="40">
        <div class="info-usuario-buscado">
            <a class="nombre" href=""></a>
            <span class="usuario"></span>
        </div>
        <button type="button" class="btn-seguir"></button>
    `;

    const imgAvatar = card.querySelector('.avatar');
    if (imgAvatar) {
        imgAvatar.src = usuarioObj.avatar || 'img/jose_torres.jpg';
        imgAvatar.alt = usuarioObj.usuario ? `Avatar de ${usuarioObj.usuario}` : 'Avatar';
    }

    const enlaceNombre = card.querySelector('.nombre');
    enlaceNombre.href = `tikrayperfil.html?id=${encodeURIComponent(usuarioObj.id)}`;
    enlaceNombre.textContent = usuarioObj.usuario;
    card.querySelector('.usuario').textContent = `@${usuarioObj.usuario}`;

    const btnSeguir = card.querySelector('.btn-seguir');
    if (btnSeguir) {
        btnSeguir.dataset.userId = usuarioObj.id;
        btnSeguir.textContent = usuarioObj.siguiendo ? 'Siguiendo' : 'Seguir';
    }

    return card;
}

function crearTarjetaPost(post) {
    const article = document.createElement('article');
    article.className = 'post';
    article.dataset.postId = post.id;

    const activoLike = post.liked ? ' activo' : '';
    const activoRepost = post.reposted ? ' activo' : '';
    const totalReposts = Number(post.total_reposts ?? 0);
    const totalComentarios = Number(post.total_comentarios ?? 0);

    article.innerHTML = `
        <img class="avatar" alt="" width="40" height="40">
        <div class="post-cuerpo">
            <div class="post-datos">
                <a class="nombre" href=""></a>
                <span class="usuario"></span>
                <span class="tiempo"></span>
            </div>
            <p class="post-texto"></p>
            <div class="post-botones">
                <button type="button" class="boton-accion boton-comentar" data-id="${post.id}">💬 <span class="numero-comentarios">${totalComentarios}</span></button>
                <button type="button" class="boton-accion boton-repost${activoRepost}" data-id="${post.id}">🔁 <span class="numero-reposts">${totalReposts}</span></button>
                <button type="button" class="boton-accion boton-like${activoLike}" data-id="${post.id}">❤️ <span class="numero-likes">${Number(post.total_likes ?? 0)}</span></button>
            </div>
        </div>
    `;

    const imgAvatar = article.querySelector('.avatar');
    if (imgAvatar) {
        imgAvatar.src = post.avatar || 'img/jose_torres.jpg';
        imgAvatar.alt = post.autor ? `Avatar de ${post.autor}` : 'Avatar';
    }

    const enlaceNombre = article.querySelector('.nombre');
    enlaceNombre.href = `tikrayperfil.html?id=${encodeURIComponent(post.usuario_id)}`;
    enlaceNombre.textContent = post.autor;
    article.querySelector('.usuario').textContent = `@${post.autor}`;
    article.querySelector('.tiempo').textContent = `· ${post.tiempo || 'ahora'}`;
    article.querySelector('.post-texto').textContent = post.texto;

    return article;
}

async function ejecutarBusqueda(termino = '') {
    if (!timelineResultados) {
        return;
    }

    const consulta = termino.trim();

    try {
        const url = `backend/buscar.php?q=${encodeURIComponent(consulta)}`;
        const respuesta = await fetch(url);

        if (respuesta.status === 401) {
            window.location.replace('iniciosesion.html');
            return;
        }

        const datos = await respuesta.json();
        if (!respuesta.ok || !datos.success) {
            return;
        }

        timelineResultados.innerHTML = '';

        const usuarios = datos.usuarios || [];
        const posts = datos.posts || [];

        usuarios.forEach(function (u) {
            timelineResultados.appendChild(crearTarjetaUsuario(u));
        });

        posts.forEach(function (p) {
            timelineResultados.appendChild(crearTarjetaPost(p));
        });

        if (usuarios.length === 0 && posts.length === 0) {
            const vacio = document.createElement('p');
            vacio.className = 'post-texto';
            vacio.style.padding = '20px';
            vacio.textContent = consulta
                ? `No se encontraron resultados para "${consulta}".`
                : 'Todavía no hay publicaciones.';
            timelineResultados.appendChild(vacio);
        }
    } catch (error) {
        console.error('Error al buscar:', error);
    }
}

async function cargarTendenciasExplorar() {
    const widget = widgetsDerecha[0] || null;
    if (!widget) return;

    try {
        const res = await fetch('backend/tendencias.php');
        if (!res.ok) return;
        const datos = await res.json();
        if (!datos.success || !Array.isArray(datos.tendencias)) return;

        const h3 = widget.querySelector('h3');
        widget.innerHTML = '';
        if (h3) widget.appendChild(h3);

        datos.tendencias.forEach(function (t) {
            const item = document.createElement('div');
            item.className = 'tendencia-item';
            item.dataset.consulta = t.consulta || t.titulo;
            item.style.cursor = 'pointer';
            item.innerHTML = '<small></small><p></p><small></small>';
            const smalls = item.querySelectorAll('small');
            smalls[0].textContent = t.categoria || 'Tendencia';
            item.querySelector('p').textContent = t.titulo;
            smalls[1].textContent = t.total || '';
            widget.appendChild(item);
        });
    } catch (error) {
        console.error('Error al cargar tendencias en Explorar:', error);
    }
}

async function cargarSugerenciasExplorar() {
    const widget = widgetsDerecha[1] || null;
    if (!widget) return;

    try {
        const res = await fetch('backend/sugerencias_seguir.php');
        if (!res.ok) return;
        const datos = await res.json();
        if (!datos.success || !Array.isArray(datos.sugerencias)) return;

        const h3 = widget.querySelector('h3');
        widget.innerHTML = '';
        if (h3) widget.appendChild(h3);

        if (datos.sugerencias.length === 0) {
            const p = document.createElement('p');
            p.style.cssText = 'font-size:0.85rem;color:var(--texto-suave);padding:8px 0;';
            p.textContent = 'No hay nuevas sugerencias por ahora.';
            widget.appendChild(p);
            return;
        }

        datos.sugerencias.forEach(function (s) {
            const row = document.createElement('div');
            row.className = 'sugerencia-usuario';

            const img = document.createElement('img');
            img.className = 'avatar-sugerencia';
            img.src = s.avatar || 'img/jose_torres.jpg';
            img.alt = `Avatar de ${s.usuario}`;
            img.width = 40;
            img.height = 40;

            const info = document.createElement('div');
            info.className = 'sugerencia-info';

            const link = document.createElement('a');
            link.className = 'nombre';
            link.href = `tikrayperfil.html?id=${encodeURIComponent(s.id)}`;
            link.textContent = s.usuario;

            const handle = document.createElement('span');
            handle.className = 'usuario';
            handle.textContent = `@${s.usuario}`;

            info.append(link, handle);

            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn-seguir';
            btn.dataset.userId = s.id;
            btn.textContent = 'Seguir';

            row.append(img, info, btn);
            widget.appendChild(row);
        });
    } catch (error) {
        console.error('Error al cargar sugerencias en Explorar:', error);
    }
}

if (formBusqueda && inputBusqueda) {
    formBusqueda.addEventListener('submit', function (evento) {
        evento.preventDefault();
        clearTimeout(temporizadorBusqueda);
        ejecutarBusqueda(inputBusqueda.value);
    });

    inputBusqueda.addEventListener('input', function () {
        clearTimeout(temporizadorBusqueda);
        temporizadorBusqueda = setTimeout(function () {
            ejecutarBusqueda(inputBusqueda.value);
        }, 250);
    });
}

document.addEventListener('click', async function (evento) {
    const btnSeguir = evento.target.closest('.btn-seguir[data-user-id]');
    if (btnSeguir) {
        btnSeguir.disabled = true;
        try {
            const formData = new FormData();
            formData.append('usuario_id', btnSeguir.dataset.userId);

            const respuesta = await fetch('backend/seguir.php', {
                method: 'POST',
                body: formData
            });

            if (respuesta.status === 401) {
                window.location.replace('iniciosesion.html');
                return;
            }

            const resultado = await respuesta.json();
            if (respuesta.ok && resultado.success) {
                btnSeguir.textContent = resultado.siguiendo ? 'Siguiendo' : 'Seguir';
                cargarSugerenciasExplorar();
            }
        } catch (error) {
            console.error('Error al seguir en Explorar:', error);
        } finally {
            btnSeguir.disabled = false;
        }
        return;
    }

    const tendencia = evento.target.closest('.tendencia-item, .tendencia');
    if (tendencia && inputBusqueda) {
        const consulta = tendencia.dataset.consulta || tendencia.querySelector('p')?.textContent || '';
        inputBusqueda.value = consulta.trim();
        ejecutarBusqueda(inputBusqueda.value);
        return;
    }

    if (!timelineResultados || !timelineResultados.contains(evento.target)) {
        return;
    }

    const botonComentar = evento.target.closest('.boton-comentar');
    if (botonComentar) {
        const postEl = botonComentar.closest('.post');
        const postId = botonComentar.dataset.id || postEl?.dataset.postId;
        alternarComentariosSearch(postEl, postId);
        return;
    }

    const botonLike = evento.target.closest('.boton-like');
    if (botonLike && botonLike.dataset.id) {
        botonLike.disabled = true;
        try {
            const formData = new FormData();
            formData.append('post_id', botonLike.dataset.id);

            const respuesta = await fetch('backend/dar_like.php', {
                method: 'POST',
                body: formData
            });

            if (respuesta.status === 401) {
                window.location.replace('iniciosesion.html');
                return;
            }

            const resultado = await respuesta.json();
            if (respuesta.ok && resultado.success) {
                botonLike.classList.toggle('activo', Boolean(resultado.liked));
                const numero = botonLike.querySelector('.numero-likes');
                if (numero) {
                    numero.textContent = Number(resultado.total_likes);
                }
            }
        } catch (error) {
            console.error('Error al dar like en Explorar:', error);
        } finally {
            botonLike.disabled = false;
        }
        return;
    }

    const botonRepost = evento.target.closest('.boton-repost');
    if (botonRepost && botonRepost.dataset.id) {
        botonRepost.disabled = true;
        try {
            const formData = new FormData();
            formData.append('post_id', botonRepost.dataset.id);

            const respuesta = await fetch('backend/repost.php', {
                method: 'POST',
                body: formData
            });

            if (respuesta.status === 401) {
                window.location.replace('iniciosesion.html');
                return;
            }

            const resultado = await respuesta.json();
            if (respuesta.ok && resultado.success) {
                botonRepost.classList.toggle('activo', Boolean(resultado.reposted));
                const numero = botonRepost.querySelector('.numero-reposts');
                if (numero) {
                    numero.textContent = Number(resultado.total_reposts);
                }
            }
        } catch (error) {
            console.error('Error al repostear en Explorar:', error);
        } finally {
            botonRepost.disabled = false;
        }
    }
});

const paramsBusqueda = new URLSearchParams(window.location.search);
const consultaInicial = paramsBusqueda.get('q') || '';
if (consultaInicial && inputBusqueda) {
    inputBusqueda.value = consultaInicial;
    ejecutarBusqueda(consultaInicial);
} else {
    ejecutarBusqueda('');
}

cargarTendenciasExplorar();
cargarSugerenciasExplorar();