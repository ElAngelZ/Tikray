/* ==========================================================
   PRINCIPAL.JS - Lógica de la página principal (feed)
   Archivo HTML: tikrayprinc.html
   ========================================================== */

const formPost = document.getElementById('form-post');
const cajaTexto = document.getElementById('caja-texto');
const contador = document.getElementById('contador');
const botonPublicar = document.getElementById('boton-publicar');
const listaPosts = document.getElementById('lista-posts');
const buscador = document.getElementById('buscador');
const contenedorTendencias = document.querySelector('.tendencias');
const avatarNuevoPost = document.querySelector('.nuevo-post .avatar');

const MAXIMO = 280;
let avatarUsuarioActual = avatarNuevoPost?.getAttribute('src') || 'img/jose_torres.jpg';

function actualizarAvatarFormulario(src) {
    if (!src) return;
    avatarUsuarioActual = src;
    if (avatarNuevoPost) {
        avatarNuevoPost.src = src;
    }
}

async function cargarAvatarUsuarioActual() {
    if (!avatarNuevoPost) return;

    avatarNuevoPost.addEventListener('error', function () {
        if (avatarNuevoPost.getAttribute('src') !== 'img/jose_torres.jpg') {
            avatarNuevoPost.src = 'img/jose_torres.jpg';
        }
    });

    try {
        const res = await fetch('backend/perfil.php');
        if (!res.ok) return;
        const datos = await res.json();
        const avatarPerfil =
            datos?.usuario?.avatar ||
            datos?.perfil?.avatar ||
            datos?.avatar;

        if (avatarPerfil) {
            actualizarAvatarFormulario(avatarPerfil);
        }
    } catch (err) {
        console.error('No se pudo obtener el avatar del usuario actual:', err);
    }
}

function actualizarContador() {
    if (!cajaTexto || !contador || !botonPublicar) return;
    const quedan = MAXIMO - cajaTexto.value.length;
    contador.textContent = quedan;

    contador.classList.toggle('aviso', quedan <= 20 && quedan > 0);
    contador.classList.toggle('limite', quedan === 0);

    botonPublicar.disabled = cajaTexto.value.trim() === '';
}

function crearElementoComentario(com) {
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

function alternarCajaComentarios(postEl, postId) {
    if (!postId) return;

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
                listaCom.appendChild(crearElementoComentario(c));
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
            listaCom.appendChild(crearElementoComentario(data.comentario));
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

function crearPost(texto, autor, postId, opciones = {}) {
    const post = document.createElement('article');
    post.className = 'post';
    if (postId) post.dataset.postId = postId;

    const tiempo = opciones.tiempo || 'ahora';
    const likes = Number(opciones.totalLikes ?? 0);
    const comentarios = Number(opciones.totalComentarios ?? 0);
    const reposts = Number(opciones.totalReposts ?? 0);
    const liked = Boolean(opciones.liked);
    const reposted = Boolean(opciones.reposted);
    const usuarioId = opciones.usuarioId;

    post.innerHTML = `
        <img class="avatar" alt="" width="40" height="40">
        <div class="post-cuerpo">
            <div class="post-datos">
                <span class="nombre"></span>
                <span class="usuario"></span>
                <span class="tiempo">· ahora</span>
            </div>
            <p class="post-texto"></p>
            <div class="post-botones">
                <button type="button" class="boton-accion boton-comentar" data-id="">💬 <span class="numero-comentarios">${comentarios}</span></button>
                <button type="button" class="boton-accion boton-repost${reposted ? ' activo' : ''}" data-id="">🔁 <span class="numero-reposts">${reposts}</span></button>
                <button type="button" class="boton-accion boton-like${liked ? ' activo' : ''}" data-id="">❤️ <span class="numero-likes">${likes}</span></button>
            </div>
        </div>
    `;

    const nombreEl = post.querySelector('.nombre');
    if (usuarioId) {
        const enlace = document.createElement('a');
        enlace.href = `tikrayperfil.html?id=${encodeURIComponent(usuarioId)}`;
        enlace.textContent = autor;
        nombreEl.appendChild(enlace);
    } else {
        nombreEl.textContent = autor;
    }

    const imgAvatar = post.querySelector('.avatar');
    if (imgAvatar) {
        imgAvatar.src = opciones.avatar || 'img/jose_torres.jpg';
        imgAvatar.alt = autor ? `Avatar de ${autor}` : 'Avatar';
    }

    post.querySelector('.usuario').textContent = `@${autor}`;
    post.querySelector('.tiempo').textContent = `· ${tiempo}`;
    post.querySelector('.post-texto').textContent = texto;

    const botonLike = post.querySelector('.boton-like');
    const botonRepost = post.querySelector('.boton-repost');
    const botonComentar = post.querySelector('.boton-comentar');

    if (postId) {
        if (botonLike) botonLike.dataset.id = postId;
        if (botonRepost) botonRepost.dataset.id = postId;
        if (botonComentar) botonComentar.dataset.id = postId;
    }

    return post;
}

async function cargarTendencias() {
    if (!contenedorTendencias) return;

    try {
        const res = await fetch('backend/tendencias.php');
        if (!res.ok) return;
        const datos = await res.json();
        if (!datos.success || !Array.isArray(datos.tendencias)) return;

        const titulo = contenedorTendencias.querySelector('h3');
        contenedorTendencias.innerHTML = '';
        if (titulo) contenedorTendencias.appendChild(titulo);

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
            contenedorTendencias.appendChild(item);
        });
    } catch (err) {
        console.error('Error al cargar tendencias:', err);
    }
}

async function cargarPostsReales() {
    if (!listaPosts) return;

    try {
        const respuesta = await fetch('backend/cargar_feed.php');

        if (respuesta.status === 401) {
            window.location.replace('iniciosesion.html');
            return;
        }

        const datos = await respuesta.json();
        if (!respuesta.ok || !datos.success) return;

        if (datos.usuario && datos.usuario.avatar) {
            actualizarAvatarFormulario(datos.usuario.avatar);
        } else if (datos.usuario_id && Array.isArray(datos.posts)) {
            const postPropio = datos.posts.find(function (item) {
                return Number(item.usuario_id) === Number(datos.usuario_id) && item.avatar;
            });
            if (postPropio) {
                actualizarAvatarFormulario(postPropio.avatar);
            }
        }

        listaPosts.innerHTML = '';

        if (!datos.posts || datos.posts.length === 0) {
            const vacio = document.createElement('p');
            vacio.className = 'post-texto';
            vacio.style.padding = '20px';
            vacio.textContent = 'Todavía no hay publicaciones';
            listaPosts.appendChild(vacio);
            return;
        }

        datos.posts.forEach(function (p) {
            listaPosts.appendChild(
                crearPost(p.texto, p.autor, p.id, {
                    tiempo: p.tiempo,
                    totalLikes: p.total_likes,
                    totalComentarios: p.total_comentarios,
                    totalReposts: p.total_reposts,
                    liked: p.liked,
                    reposted: p.reposted,
                    usuarioId: p.usuario_id,
                    avatar: p.avatar
                })
            );
        });
    } catch (error) {
        console.error('Error al cargar los posts:', error);
    }
}

async function publicar(evento) {
    evento.preventDefault();

    const texto = cajaTexto.value.trim();
    if (texto === '') return;

    botonPublicar.disabled = true;

    try {
        const datos = new FormData(formPost);
        datos.set('texto', texto);

        const respuesta = await fetch('backend/procesar_post.php', {
            method: 'POST',
            body: datos
        });

        const resultado = await respuesta.json();

        if (!respuesta.ok || !resultado.success) {
            alert(resultado.message || 'No se pudo publicar el post');
            actualizarContador();
            return;
        }

        const autorReal = resultado.autor || 'usuario';
        const avatarReal = resultado.avatar || avatarUsuarioActual || 'img/jose_torres.jpg';
        actualizarAvatarFormulario(avatarReal);

        listaPosts.prepend(
            crearPost(texto, autorReal, resultado.post_id, {
                usuarioId: resultado.usuario_id,
                avatar: avatarReal
            })
        );
        cajaTexto.value = '';
        actualizarContador();
        cargarTendencias();
    } catch (error) {
        console.error('Error al publicar:', error);
        alert('Error de conexión con el servidor');
        actualizarContador();
    }
}

async function darLike(botonLike) {
    const postId = botonLike.dataset.id;
    const numero = botonLike.querySelector('.numero-likes');

    if (!postId) {
        let likes = Number(numero.textContent);
        if (botonLike.classList.contains('activo')) {
            botonLike.classList.remove('activo');
            likes = likes - 1;
        } else {
            botonLike.classList.add('activo');
            likes = likes + 1;
        }
        numero.textContent = likes;
        return;
    }

    botonLike.disabled = true;
    try {
        const formData = new FormData();
        formData.append('post_id', postId);

        const respuesta = await fetch('backend/dar_like.php', {
            method: 'POST',
            body: formData
        });

        if (respuesta.status === 401) {
            window.location.replace('iniciosesion.html');
            return;
        }

        const resultado = await respuesta.json();
        if (!respuesta.ok || !resultado.success) {
            alert(resultado.message || 'No se pudo actualizar el me gusta');
            return;
        }

        botonLike.classList.toggle('activo', Boolean(resultado.liked));
        numero.textContent = Number(resultado.total_likes);
    } catch (error) {
        console.error('Error al dar like:', error);
        alert('Error de conexión con el servidor');
    } finally {
        botonLike.disabled = false;
    }
}

async function darRepost(botonRepost) {
    const postId = botonRepost.dataset.id;
    const numero = botonRepost.querySelector('.numero-reposts');
    if (!postId) return;

    botonRepost.disabled = true;
    try {
        const formData = new FormData();
        formData.append('post_id', postId);

        const respuesta = await fetch('backend/repost.php', {
            method: 'POST',
            body: formData
        });

        if (respuesta.status === 401) {
            window.location.replace('iniciosesion.html');
            return;
        }

        const resultado = await respuesta.json();
        if (!respuesta.ok || !resultado.success) {
            alert(resultado.message || 'No se pudo actualizar el repost');
            return;
        }

        botonRepost.classList.toggle('activo', Boolean(resultado.reposted));
        if (numero) numero.textContent = Number(resultado.total_reposts);
    } catch (error) {
        console.error('Error al repostear:', error);
        alert('Error de conexión con el servidor');
    } finally {
        botonRepost.disabled = false;
    }
}

function buscarPosts() {
    if (!buscador || !listaPosts) return;
    const palabra = buscador.value.trim().toLowerCase();
    const posts = listaPosts.querySelectorAll('.post');

    posts.forEach(function (post) {
        const texto = (post.querySelector('.post-texto')?.textContent || '').toLowerCase();
        const nombre = (post.querySelector('.nombre')?.textContent || '').toLowerCase();
        const usuario = (post.querySelector('.usuario')?.textContent || '').toLowerCase();

        const coincide =
            palabra === '' ||
            texto.includes(palabra) ||
            nombre.includes(palabra) ||
            usuario.includes(palabra);

        post.classList.toggle('oculto', !coincide);
    });
}

if (cajaTexto) cajaTexto.addEventListener('input', actualizarContador);
if (formPost) formPost.addEventListener('submit', publicar);
if (buscador) {
    buscador.addEventListener('input', buscarPosts);
    buscador.addEventListener('keydown', function (evento) {
        if (evento.key === 'Enter' && buscador.value.trim() !== '') {
            evento.preventDefault();
            window.location.href = `tikray-search.html?q=${encodeURIComponent(buscador.value.trim())}`;
        }
    });
}

if (contenedorTendencias) {
    contenedorTendencias.addEventListener('click', function (evento) {
        const item = evento.target.closest('.tendencia');
        if (!item) return;
        const consulta = item.dataset.consulta || item.querySelector('p')?.textContent || '';
        if (consulta.trim() !== '') {
            window.location.href = `tikray-search.html?q=${encodeURIComponent(consulta.trim())}`;
        }
    });
}

if (listaPosts) {
    listaPosts.addEventListener('click', function (evento) {
        const botonLike = evento.target.closest('.boton-like');
        if (botonLike) {
            darLike(botonLike);
            return;
        }

        const botonRepost = evento.target.closest('.boton-repost');
        if (botonRepost) {
            darRepost(botonRepost);
            return;
        }

        const botonComentar = evento.target.closest('.boton-comentar');
        if (botonComentar) {
            const postEl = botonComentar.closest('.post');
            const postId = botonComentar.dataset.id || postEl?.dataset.postId;
            alternarCajaComentarios(postEl, postId);
        }
    });
}

actualizarContador();
cargarPostsReales();
cargarTendencias();
cargarAvatarUsuarioActual()