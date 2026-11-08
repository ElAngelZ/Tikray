/* ==========================================================
   BUSCAR.JS - Lógica de búsqueda (Explorar)
   Backend: backend/buscar.php
   ========================================================== */

const formBusqueda = document.getElementById('form-busqueda');
const inputBusqueda = document.getElementById('busqueda-principal');
const filtros = document.getElementById('filtros-busqueda');
const contenedorResultados = document.getElementById('resultados-busqueda');

let filtroActual = 'posts';
let debounceTimer = null;

// Renderizar posts en el contenedor
function renderPosts(posts) {
    if (!posts || posts.length === 0) {
        contenedorResultados.innerHTML = '<p class="sin-posts">No se encontraron publicaciones</p>';
        return;
    }

    contenedorResultados.innerHTML = posts.map(post => `
        <article class="post">
            <div class="avatar"></div>
            <div class="post-cuerpo">
                <div class="post-datos">
                    <a class="nombre" href="../backend/perfil.php?id=${post.autor_id}">${escapeHtml(post.autor)}</a>
                    <span class="tiempo">· ${formatearFecha(post.creado_en)}</span>
                </div>
                <p class="post-texto">${escapeHtml(post.texto)}</p>
                <div class="post-botones">
                    <button type="button" class="boton-accion">💬 ${post.total_comentarios}</button>
                    <button type="button" class="boton-accion">🔁</button>
                    <button type="button"
                        class="boton-accion boton-like${post.yo_di_like ? ' activo' : ''}"
                        data-post-id="${post.id}">❤️ <span class="numero-likes">${post.total_likes}</span></button>
                </div>
            </div>
        </article>
    `).join('');
}

// Renderizar usuarios en el contenedor
function renderUsuarios(usuarios) {
    if (!usuarios || usuarios.length === 0) {
        contenedorResultados.innerHTML = '<p class="sin-posts">No se encontraron usuarios</p>';
        return;
    }

    contenedorResultados.innerHTML = usuarios.map(user => `
        <div class="resultado-usuario-card">
            <div class="avatar"></div>
            <div class="info-usuario-buscado">
                <span class="nombre">${escapeHtml(user.usuario)}</span>
                <span class="usuario">@${escapeHtml(user.usuario)}</span>
                <p class="bio-corta">${user.total_posts} publicaciones</p>
            </div>
            <button type="button" class="btn-seguir" data-user-id="${user.id}">Seguir</button>
        </div>
    `).join('');
}

// Escape HTML para prevenir XSS
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Formatear fecha relativa
function formatearFecha(fechaStr) {
    const fecha = new Date(fechaStr);
    const ahora = new Date();
    const diff = Math.floor((ahora - fecha) / 1000);

    if (diff < 60) return 'ahora';
    if (diff < 3600) return `${Math.floor(diff / 60)}m`;
    if (diff < 86400) return `${Math.floor(diff / 3600)}h`;
    if (diff < 604800) return `${Math.floor(diff / 86400)}d`;
    return fecha.toLocaleDateString('es-ES', { day: 'numeric', month: 'short' });
}

// Realizar búsqueda
async function buscar() {
    const q = inputBusqueda.value.trim();
    if (q.length < 2) {
        contenedorResultados.innerHTML = '<p class="sin-posts">Escribe al menos 2 caracteres</p>';
        return;
    }

    contenedorResultados.innerHTML = '<p class="sin-posts">Buscando...</p>';

    try {
        const resp = await fetch(`../backend/buscar.php?q=${encodeURIComponent(q)}&tipo=${filtroActual}`);
        const data = await resp.json();

        if (data.ok) {
            if (filtroActual === 'usuarios') {
                renderUsuarios(data.usuarios);
            } else {
                renderPosts(data.posts);
            }
            // Re-bind like buttons for new posts
            bindLikeButtons();
        } else {
            contenedorResultados.innerHTML = `<p class="sin-posts">Error: ${data.error}</p>`;
        }
    } catch (e) {
        console.error(e);
        contenedorResultados.innerHTML = '<p class="sin-posts">Error de conexión</p>';
    }
}

// Bind like buttons (delegated)
function bindLikeButtons() {
    // Remove old listener if any
    contenedorResultados.removeEventListener('click', handleLikeClick);
    contenedorResultados.addEventListener('click', handleLikeClick);
}

async function handleLikeClick(e) {
    const btn = e.target.closest('.boton-like');
    if (!btn) return;

    const postId = btn.dataset.postId;
    const csrfToken = document.querySelector('meta[name="csrf"]')?.content;

    if (!csrfToken) return; // Not logged in from this page

    try {
        const resp = await fetch('../backend/dar_like.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ post_id: parseInt(postId), csrf: csrfToken })
        });
        const data = await resp.json();

        if (data.ok) {
            btn.classList.toggle('activo', data.liked);
            btn.querySelector('.numero-likes').textContent = data.total;
        }
    } catch (err) {
        console.error(err);
    }
}

// Eventos
inputBusqueda.addEventListener('input', () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(buscar, 300);
});

filtros.addEventListener('click', (e) => {
    const btn = e.target.closest('.filtro-btn');
    if (!btn) return;

    document.querySelectorAll('.filtro-btn').forEach(b => b.classList.remove('activo'));
    btn.classList.add('activo');
    filtroActual = btn.dataset.filtro;
    buscar();
});

// Initial bind
bindLikeButtons();