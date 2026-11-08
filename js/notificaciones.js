/* ==========================================================
   NOTIFICACIONES.JS - Notifications page logic
   Works with: tikraynoti.html → backend/notificaciones.php
   ========================================================== */

const tabs = document.querySelectorAll('.notification-tab');
const panel = document.getElementById('notifications-list');

let notifCache = { todas: [], menciones: [] };

// Tab switching
tabs.forEach(tab => {
    tab.addEventListener('click', () => {
        tabs.forEach(t => {
            t.classList.remove('active');
            t.setAttribute('aria-selected', 'false');
        });
        tab.classList.add('active');
        tab.setAttribute('aria-selected', 'true');
        render(tab.dataset.tab);
    });
});

async function load() {
    try {
        const res = await fetch('../backend/notificaciones.php');
        const data = await res.json();
        if (data.ok) {
            notifCache.todas = data.todas || [];
            notifCache.menciones = data.menciones || [];
            render('todas');
        }
    } catch (e) { console.error(e); }
}

function render(tipo) {
    const items = notifCache[tipo];
    if (!items || items.length === 0) {
        panel.innerHTML = `
            <div class="empty-state" role="status">
                <svg class="empty-state-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.73 21a2 2 0 0 1-3.46 0"/></svg>
                <h2 class="empty-state-title">${tipo === 'todas' ? 'No hay notificaciones' : 'No hay menciones'}</h2>
                <p class="empty-state-text">${tipo === 'todas' ? 'Cuando alguien interactúe con tus posts, aparecerán aquí.' : 'Cuando te mencionen, verás aquí.'}</p>
            </div>`;
        return;
    }

    panel.innerHTML = items.map(n => `
        <article class="notification-item${n.leido ? '' : ' unread'}" data-id="${n.id}">
            <img src="../${n.avatar_url || 'img/avatar.png'}" alt="" class="notification-avatar" aria-hidden="true">
            <div class="notification-content">
                <div class="notification-header">
                    <a href="../backend/perfil.php?id=${n.actor_id}" class="notification-actor">${escapeHtml(n.actor_usuario)}</a>
                    <span class="notification-action">${escapeHtml(n.tipo_texto)}</span>
                    <time class="notification-time" datetime="${n.creado_en}">${formatearFecha(n.creado_en)}</time>
                </div>
                <p class="notification-text">${escapeHtml(n.texto)}</p>
            </div>
        </article>
    `).join('');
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

// Initial load + polling
load();
setInterval(load, 30000);