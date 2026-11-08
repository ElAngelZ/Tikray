/* ==========================================================
   PRINCIPAL.JS - Lógica de la página principal (feed)
   Backend: index.php, procesar_post.php, dar_like.php
   ========================================================== */

const formPost = document.getElementById('form-post');
const cajaTexto = document.getElementById('caja-texto');
const contador = document.getElementById('contador');
const botonPublicar = document.getElementById('boton-publicar');
const botonPostear = document.getElementById('boton-postear');
const listaPosts = document.getElementById('lista-posts');
const buscador = document.getElementById('buscador');

const MAXIMO = 280;

// Cuenta los caracteres al escribir un post.
function actualizarContador() {
    const quedan = MAXIMO - cajaTexto.value.length;
    contador.textContent = quedan;

    contador.classList.toggle('aviso', quedan <= 20 && quedan > 0);
    contador.classList.toggle('limite', quedan === 0);

    botonPublicar.disabled = cajaTexto.value.trim() === '';
}

// Da y quita like vía AJAX
async function darLike(botonLike) {
    const postId = botonLike.dataset.postId;
    if (!postId) return;

    const numero = botonLike.querySelector('.numero-likes');
    const csrfToken = document.querySelector('meta[name="csrf"]').content;

    try {
        const respuesta = await fetch('dar_like.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ post_id: parseInt(postId), csrf: csrfToken })
        });

        const resultado = await respuesta.json();

        if (resultado.ok) {
            botonLike.classList.toggle('activo', resultado.liked);
            numero.textContent = resultado.total;
        } else {
            console.error('Error like:', resultado.error);
            // Revert visual change on error
            botonLike.classList.toggle('activo');
        }
    } catch (error) {
        console.error('Error de red:', error);
        botonLike.classList.toggle('activo');
    }
}

// Filtra los posts con el buscador (client-side)
function buscarPosts() {
    const palabra = buscador.value.trim().toLowerCase();
    const posts = listaPosts.querySelectorAll('.post');

    posts.forEach(function (post) {
        const textoDelPost = post.textContent.toLowerCase();
        const coincide = textoDelPost.includes(palabra);
        post.classList.toggle('oculto', !coincide);
    });
}

// Eventos
cajaTexto.addEventListener('input', actualizarContador);
buscador.addEventListener('input', buscarPosts);

// Delegación de eventos para likes (funciona con posts nuevos también)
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