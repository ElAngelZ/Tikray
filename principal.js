/* ==========================================================
   PRINCIPAL.JS - Lógica de la página principal (feed)
   Archivo HTML: tikrayprinc.html

   Qué hace:
   1. Cuenta los caracteres al escribir un post.
   2. Publica el post nuevo arriba de la lista.
   3. Da y quita "me gusta" (corazón).
   4. Filtra los posts con el buscador.
   (Todavía no hay base de datos: al recargar la página
   los posts nuevos y los likes se pierden.)
   ========================================================== */

// ---------- Elementos de la página ----------
const formPost = document.getElementById('form-post');
const cajaTexto = document.getElementById('caja-texto');
const contador = document.getElementById('contador');
const botonPublicar = document.getElementById('boton-publicar');
const botonPostear = document.getElementById('boton-postear');
const listaPosts = document.getElementById('lista-posts');
const buscador = document.getElementById('buscador');

// Máximo de caracteres por post
const MAXIMO = 280;


// ---------- 1. Contador de caracteres ----------
function actualizarContador() {
    const quedan = MAXIMO - cajaTexto.value.length;
    contador.textContent = quedan;

    // Colores: aviso cuando quedan 20 o menos, límite cuando llega a 0
    contador.classList.toggle('aviso', quedan <= 20 && quedan > 0);
    contador.classList.toggle('limite', quedan === 0);

    // El botón solo se activa si hay algo escrito
    botonPublicar.disabled = cajaTexto.value.trim() === '';
}


// ---------- 2. Publicar un post ----------
function crearPost(texto) {
    const post = document.createElement('article');
    post.className = 'post';

    post.innerHTML = `
        <div class="avatar"></div>
        <div class="post-cuerpo">
            <div class="post-datos">
                <span class="nombre">Tú</span>
                <span class="usuario">@tu_usuario</span>
                <span class="tiempo">· ahora</span>
            </div>
            <p class="post-texto"></p>
            <div class="post-botones">
                <button type="button" class="boton-accion">💬</button>
                <button type="button" class="boton-accion">🔁</button>
                <button type="button" class="boton-accion boton-like">❤️ <span class="numero-likes">0</span></button>
            </div>
        </div>
    `;

    // textContent (y no innerHTML) para que nadie pueda meter código en su post
    post.querySelector('.post-texto').textContent = texto;

    return post;
}

function publicar(evento) {
    evento.preventDefault(); // evita que se recargue la página

    const texto = cajaTexto.value.trim();
    if (texto === '') {
        return;
    }

    listaPosts.prepend(crearPost(texto)); // lo pone al principio de la lista
    cajaTexto.value = '';
    actualizarContador();
}


// ---------- 3. Me gusta ----------
function darLike(botonLike) {
    const numero = botonLike.querySelector('.numero-likes');
    let likes = Number(numero.textContent);

    if (botonLike.classList.contains('activo')) {
        // Ya tenía like: se lo quitamos
        botonLike.classList.remove('activo');
        likes = likes - 1;
    } else {
        // No tenía like: se lo ponemos
        botonLike.classList.add('activo');
        likes = likes + 1;
    }

    numero.textContent = likes;
}


// ---------- 4. Buscador ----------
function buscarPosts() {
    const palabra = buscador.value.trim().toLowerCase();
    const posts = listaPosts.querySelectorAll('.post');

    posts.forEach(function (post) {
        const textoDelPost = post.textContent.toLowerCase();
        const coincide = textoDelPost.includes(palabra);

        // Si no coincide con lo que se busca, se esconde
        post.classList.toggle('oculto', !coincide);
    });
}


// ---------- Eventos ----------
cajaTexto.addEventListener('input', actualizarContador);
formPost.addEventListener('submit', publicar);
buscador.addEventListener('input', buscarPosts);

// Un solo evento para todos los corazones (también los de posts nuevos)
listaPosts.addEventListener('click', function (evento) {
    const botonLike = evento.target.closest('.boton-like');
    if (botonLike) {
        darLike(botonLike);
    }
});

// El botón "Postear" del menú lleva al cuadro de texto
botonPostear.addEventListener('click', function () {
    window.scrollTo({ top: 0, behavior: 'smooth' });
    cajaTexto.focus();
});

// Dejar el contador listo al abrir la página
actualizarContador();
