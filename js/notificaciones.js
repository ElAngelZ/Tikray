/* ==========================================================
   NOTIFICACIONES.JS - Lógica de notificaciones
   Backend: backend/notificaciones.php
   ========================================================== */

const tabs = document.querySelectorAll('.noti-tab');
const paneles = document.querySelectorAll('.noti-panel');

let notificacionesCache = { todas: [], menciones: [] };

// Cambiar pestaña
tabs.forEach(tab => {
    tab.addEventListener('click', () => {
        tabs.forEach(t => t.classList.remove('activo'));
        paneles.forEach(p => p.classList.add('oculto'));

        tab.classList.add('activo');
        document.getElementById(`panel-${tab.dataset.tab}`).classList.remove('oculto');
    });
});

// Cargar notificaciones
async function cargarNotificaciones() {
    try {
        const resp = await fetch('../backend/notificaciones.php');
        const data = await resp.json();

        if (data.ok) {
            notificacionesCache.todas = data.todas || [];
            notificacionesCache.menciones = data.menciones || [];
            renderizar('todas');
            renderizar('menciones');
        }
    } catch (e) {
        console.error(e);
    }
}

function renderizar(tipo) {
    const panel = document.getElementById(`panel-${tipo}`);
    const items = notificacionesCache[tipo];

    if (!items || items.length === 0) {
        panel.innerHTML = '<p class="noti-vacia">No hay notificaciones aún</p>';
        return;
    }

    panel.innerHTML = items.map(noti => `
        <div class="noti-item">
            <img src="../img/${noti.avatar || 'avatar.png'}" alt="Avatar" class="noti-avatar">
            <div class="noti-contenido">
                <div class="post-datos">
                    <span class="nombre">${escapeHtml(noti.actor_usuario)}</span>
                    <span class="usuario">@${escapeHtml(noti.actor_usuario)}</span>
                    <span class="tiempo">· ${formatearFecha(noti.creado_en)}</span>
                </div>
                <p class="noti-texto">${escapeHtml(noti.texto)}</p>
            </div>
        </div>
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

// Cargar al inicio
cargarNotificaciones();

// Poll cada 30 segundos
setInterval(cargarNotificaciones, 30000);