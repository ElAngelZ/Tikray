/* ==========================================================
   SEARCH.JS - Búsqueda en Explorar conectada a backend/buscar.php
   Archivo HTML: tikray-search.html
   ========================================================== */

const formBusqueda = document.querySelector('.formulario-busqueda-central');
const inputBusqueda = document.getElementById('busqueda-principal');
const timelineResultados = document.querySelector('.timeline-resultados');

let temporizadorBusqueda = null;

function crearTarjetaUsuario(usuarioObj) {
    const card = document.createElement('div');
    card.className = 'resultado-usuario-card';

    card.innerHTML = `
        <img class="avatar" alt="" width="40" height="40">
        <div class="info-usuario-buscado">
            <a class="nombre" href=""></a>
            <span class="usuario"></span>
        </div>
    `;

    const imgAvatar = card.querySelector(".avatar");
    if (imgAvatar) {
        imgAvatar.src = usuarioObj.avatar || "img/jose_torres.jpg";
        imgAvatar.alt = usuarioObj.usuario ? `Avatar de ${usuarioObj.usuario}` : "Avatar";
    }
    
    const enlaceNombre = card.querySelector('.nombre');
    enlaceNombre.href = `tikrayperfil.html?id=${encodeURIComponent(usuarioObj.id)}`;
    enlaceNombre.textContent = usuarioObj.usuario;
    card.querySelector('.usuario').textContent = `@${usuarioObj.usuario}`;

    return card;
}

function crearTarjetaPost(post) {
    const article = document.createElement('article');
    article.className = 'post';

    const activo = post.liked ? ' activo' : '';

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
                <button type="button" class="boton-accion">💬 ${post.total_comentarios}</button>
                <button type="button" class="boton-accion">🔁</button>
                <button type="button" class="boton-accion boton-like${activo}" data-id="${post.id}">❤️ <span class="numero-likes">${post.total_likes}</span></button>
            </div>
        </div>
    `;

    const imgAvatar = article.querySelector(".avatar");
    if (imgAvatar) {
        imgAvatar.src = post.avatar || "img/jose_torres.jpg";
        imgAvatar.alt = post.autor ? `Avatar de ${post.autor}` : "Avatar";
    }

    const enlaceNombre = article.querySelector('.nombre');
    enlaceNombre.href = `tikrayperfil.html?id=${encodeURIComponent(post.usuario_id)}`;
    enlaceNombre.textContent = post.autor;
    article.querySelector('.usuario').textContent = `@${post.autor}`;
    article.querySelector('.tiempo').textContent = `· ${post.tiempo}`;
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
        if (!respuesta.ok || !datos.success)
            return;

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

// Reutiliza dar_like.php también en los resultados de Explorar
if (timelineResultados) {
    timelineResultados.addEventListener('click', async function (evento) {
        const botonLike = evento.target.closest('.boton-like');
        if (!botonLike || !botonLike.dataset.id)
            return;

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
    });
}

ejecutarBusqueda('');