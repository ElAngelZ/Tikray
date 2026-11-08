/* ==========================================================
   PRINCIPAL.JS - Feed page logic
   Works with: backend/index.php
   ========================================================== */

const formPost = document.getElementById('form-post');
const cajaTexto = document.getElementById('caja-texto');
const contador = document.getElementById('contador');
const botonPublicar = document.getElementById('boton-publicar');
const btnPostear = document.getElementById('btn-postear');
const listaPosts = document.getElementById('lista-posts');

const MAXIMO = 280;

// Character counter
function actualizarContador() {
    const quedan = MAXIMO - cajaTexto.value.length;
    contador.textContent = quedan;

    contador.classList.toggle('warning', quedan <= 20 && quedan > 0);
    contador.classList.toggle('danger', quedan === 0);

    botonPublicar.disabled = cajaTexto.value.trim() === '';
}

// Like via AJAX
async function darLike(botonLike) {
    const postId = botonLike.dataset.postId;
    if (!postId) return;

    const countSpan = botonLike.querySelector('.post-action-count');
    const csrfToken = document.querySelector('meta[name="csrf"]')?.content;

    try {
        const res = await fetch('dar_like.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ post_id: parseInt(postId), csrf: csrfToken })
        });
        const data = await res.json();

        if (data.ok) {
            botonLike.classList.toggle('liked', data.liked);
            if (countSpan) countSpan.textContent = data.total;
        } else {
            console.error('Like error:', data.error);
            botonLike.classList.toggle('liked');
        }
    } catch (e) {
        console.error('Network error:', e);
        botonLike.classList.toggle('liked');
    }
}

// Auto-resize textarea
cajaTexto.addEventListener('input', () => {
    actualizarContador();
    cajaTexto.style.height = 'auto';
    cajaTexto.style.height = Math.min(cajaTexto.scrollHeight, 200) + 'px';
});

// Post button scroll
btnPostear?.addEventListener('click', () => {
    window.scrollTo({ top: 0, behavior: 'smooth' });
    cajaTexto.focus();
});

// Delegated events for likes
listaPosts.addEventListener('click', (e) => {
    const btn = e.target.closest('.post-action[data-post-id]');
    if (btn && btn.querySelector('svg path[d*="M20.84"]')) {
        darLike(btn);
    }
});

// Init
actualizarContador();
cajaTexto.style.height = 'auto';