/* ==========================================================
   BUSCAR.JS - Search page logic
   Works with: tikray-search.html → backend/buscar.php
   ========================================================== */

const formBusqueda = document.getElementById('form-busqueda');
const inputBusqueda = document.getElementById('busqueda-principal');
const tabs = document.getElementById('filtros-busqueda');
const contenedorResultados = document.getElementById('resultados-busqueda');

let filtroActual = 'posts';
let debounceTimer = null;

// Render posts
function renderPosts(posts) {
    if (!posts || posts.length === 0) {
        contenedorResultados.innerHTML = `
            <div class="empty-state" role="status">
                <svg class="empty-state-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                <h2 class="empty-state-title">No hay publicaciones</h2>
                <p class="empty-state-text">Intenta con otros términos de búsqueda.</p>
            </div>`;
        return;
    }

    contenedorResultados.innerHTML = posts.map(post => `
        <article class="post" data-post-id="${post.id}">
            <div class="post-header">
                <a href="../backend/perfil.php?id=${post.autor_id}" class="post-avatar-link" aria-label="Perfil de @${escapeHtml(post.autor)}">
                    <img src="../${post.avatar_url || 'img/avatar.png'}" alt="" class="post-avatar" aria-hidden="true">
                </a>
                <div class="post-meta">
                    <div class="post-author">
                        <a href="../backend/perfil.php?id=${post.autor_id}" class="post-author-name">@${escapeHtml(post.autor)}</a>
                        <span class="post-author-handle">@${escapeHtml(post.autor)}</span>
                        <time class="post-time" datetime="${post.creado_en}">${formatearFecha(post.creado_en)}</time>
                    </div>
                    <p class="post-content">${escapeHtml(post.texto)}</p>
                </div>
            </div>
            <div class="post-actions">
                <button type="button" class="post-action" aria-label="Comentarios: ${post.total_comentarios}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    <span class="post-action-count">${post.total_comentarios}</span>
                </button>
                <button type="button" class="post-action" aria-label="Repostear">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="1 4 1 10 7 10"/><polyline points="23 20 23 14 17 14"/><path d="M3 10a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4"/></svg>
                    <span class="post-action-count">0</span>
                </button>
                <button type="button"
                    class="post-action${post.yo_di_like ? ' liked' : ''}"
                    data-post-id="${post.id}"
                    aria-label="${post.yo_di_like ? 'Quitar like' : 'Dar like'}: ${post.total_likes}">
                    <svg viewBox="0 0 24 24" fill="${post.yo_di_like ? 'currentColor' : 'none'}" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                    <span class="post-action-count">${post.total_likes}</span>
                </button>
            </div>
        </article>
    `).join('');

    bindLikeButtons();
}

// Render users
function renderUsers(usuarios) {
    if (!usuarios || usuarios.length === 0) {
        contenedorResultados.innerHTML = `
            <div class="empty-state" role="status">
                <svg class="empty-state-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="12" cy="8" r="5"/><path d="M12 14v10M8 21h8"/></svg>
                <h2 class="empty-state-title">No se encontraron usuarios</h2>
                <p class="empty-state-text">Prueba con otro nombre de usuario.</p>
            </div>`;
        return;
    }

    contenedorResultados.innerHTML = usuarios.map(user => `
        <div class="user-result">
            <img src="../${user.avatar_url || 'img/avatar.png'}" alt="" class="user-result-avatar" aria-hidden="true">
            <div class="user-result-info">
                <div class="user-result-name">${escapeHtml(user.usuario)}</div>
                <div class="user-result-handle">@${escapeHtml(user.usuario)}</div>
            </div>
            <button class="follow-btn${user.ya_sigo ? ' following' : ''}" type="button" data-user-id="${user.id}">${user.ya_sigo ? 'Siguiendo' : 'Seguir'}</button>
        </div>
    `).join('');

    bindFollowButtons();
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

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

async function buscar() {
    const q = inputBusqueda.value.trim();
    if (q.length < 2) {
        contenedorResultados.innerHTML = `
            <div class="empty-state" role="status">
                <svg class="empty-state-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/></svg>
                <h2 class="empty-state-title">Escribe para buscar</h2>
                <p class="empty-state-text">Mínimo 2 caracteres para buscar publicaciones o usuarios.</p>
            </div>`;
        return;
    }

    contenedorResultados.innerHTML = `
        <div class="empty-state loading" role="status" aria-live="polite">
            <svg class="empty-state-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="10" stroke-dasharray="31.4 31.4"/></svg>
            <p class="empty-state-text">Buscando...</p>
        </div>`;

    try {
        const res = await fetch(`../backend/buscar.php?q=${encodeURIComponent(q)}&tipo=${filtroActual}`);
        const data = await res.json();

        if (data.ok) {
            if (filtroActual === 'usuarios') {
                renderUsers(data.usuarios);
            } else {
                renderPosts(data.posts);
            }
        } else {
            contenedorResultados.innerHTML = `
                <div class="empty-state" role="status">
                    <svg class="empty-state-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                    <h2 class="empty-state-title">Error</h2>
                    <p class="empty-state-text">${data.error || 'Error desconocido'}</p>
                </div>`;
        }
    } catch (e) {
        console.error(e);
        contenedorResultados.innerHTML = `
            <div class="empty-state" role="status">
                <svg class="empty-state-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                <h2 class="empty-state-title">Error de conexión</h2>
                <p class="empty-state-text">Verifica tu conexión e inténtalo de nuevo.</p>
            </div>`;
    }
}

function bindLikeButtons() {
    contenedorResultados.removeEventListener('click', handleLikeClick);
    contenedorResultados.addEventListener('click', handleLikeClick);
}

async function handleLikeClick(e) {
    const btn = e.target.closest('.post-action[data-post-id]');
    if (!btn || !btn.querySelector('svg path[d*="M20.84"]')) return;

    const postId = btn.dataset.postId;
    const csrfToken = document.querySelector('meta[name="csrf"]')?.content;
    if (!csrfToken) return;

    try {
        const res = await fetch('../backend/dar_like.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ post_id: parseInt(postId), csrf: csrfToken })
        });
        const data = await res.json();

        if (data.ok) {
            btn.classList.toggle('liked', data.liked);
            const count = btn.querySelector('.post-action-count');
            if (count) count.textContent = data.total;
        }
    } catch (err) { console.error(err); }
}

function bindFollowButtons() {
    contenedorResultados.querySelectorAll('.follow-btn').forEach(btn => {
        btn.onclick = async () => {
            const userId = btn.dataset.userId;
            const csrfToken = document.querySelector('meta[name="csrf"]')?.content;
            if (!csrfToken) return;

            const following = btn.classList.contains('following');
            try {
                const res = await fetch('../backend/seguir.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ seguido_id: parseInt(userId), accion: following ? 'dejar' : 'seguir', csrf: csrfToken })
                });
                const data = await res.json();
                if (data.ok) {
                    btn.classList.toggle('following');
                    btn.textContent = data.siguiendo ? 'Siguiendo' : 'Seguir';
                }
            } catch (err) { console.error(err); }
        };
    });
}

// Events
inputBusqueda.addEventListener('input', () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(buscar, 300);
});

tabs.addEventListener('click', (e) => {
    const btn = e.target.closest('.search-tab');
    if (!btn) return;

    document.querySelectorAll('.search-tab').forEach(b => {
        b.classList.remove('active');
        b.setAttribute('aria-selected', 'false');
    });
    btn.classList.add('active');
    btn.setAttribute('aria-selected', 'true');
    filtroActual = btn.dataset.filtro;
    buscar();
});

// Initial
bindLikeButtons();