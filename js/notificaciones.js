/* ==========================================================
   NOTIFICACIONES.JS - Pestañas "Todas" y "Menciones"
   Archivo HTML: tikraynoti.html
   ========================================================== */

(function () {
    const btnTodas = document.getElementById('todas');
    const btnMenciones = document.getElementById('menciones');
    const contenedorTodas = document.querySelector('.noti-todas');
    const contenedorMenciones = document.querySelector('.noti_menciones');
    const contenedorTendencias = document.querySelector('.tendencias');

    let filtroActual = 'todas';

    function actualizarBotonesFiltro() {
        if (btnTodas) {
            btnTodas.classList.toggle('activo', filtroActual === 'todas');
            btnTodas.setAttribute('aria-pressed', filtroActual === 'todas');
        }
        if (btnMenciones) {
            btnMenciones.classList.toggle('activo', filtroActual === 'menciones');
            btnMenciones.setAttribute('aria-pressed', filtroActual === 'menciones');
        }
    }

    function describirNotificacion(n) {
        const actor = `@${n.actor_usuario || 'usuario'}`;
        switch (n.tipo) {
            case 'like':
                return `${actor} le dio me gusta a tu publicación`;
            case 'comentario':
                return `${actor} comentó en tu publicación`;
            case 'repost':
                return `${actor} reposteó tu publicación`;
            case 'seguir':
                return `${actor} comenzó a seguirte`;
            case 'mencion':
                return `${actor} te mencionó en una publicación`;
            default:
                return `${actor} interactuó contigo`;
        }
    }

    function crearTarjetaNotificacion(n) {
        const card = document.createElement('article');
        card.className = 'post noti-item';
        if (!n.leida) {
            card.classList.add('no-leida');
        }

        const img = document.createElement('img');
        img.className = 'avatar';
        img.src = n.actor_avatar || 'img/jose_torres.jpg';
        img.alt = n.actor_usuario ? `Avatar de ${n.actor_usuario}` : 'Avatar';
        img.width = 40;
        img.height = 40;

        const cuerpo = document.createElement('div');
        cuerpo.className = 'post-cuerpo';

        const etiqueta = document.createElement('p');
        etiqueta.className = 'noti-etiqueta';
        etiqueta.textContent = n.tipo === 'mencion' ? 'Mención' : 'Actividad';

        const cabecera = document.createElement('div');
        cabecera.className = 'post-datos';

        const enlace = document.createElement('a');
        enlace.className = 'nombre noti-actor';
        enlace.href = `tikrayperfil.html?id=${encodeURIComponent(n.actor_id)}`;
        enlace.textContent = describirNotificacion(n);

        const tiempo = document.createElement('span');
        tiempo.className = 'tiempo';
        tiempo.textContent = `· ${n.tiempo || 'ahora'}`;

        cabecera.append(enlace, tiempo);
        cuerpo.append(etiqueta, cabecera);

        if (n.post_texto) {
            const p = document.createElement('p');
            p.className = 'post-texto noti-extracto';
            p.textContent = n.post_texto;
            cuerpo.appendChild(p);
        }

        card.append(img, cuerpo);
        return card;
    }

    async function cargarTendencias() {
        if (!contenedorTendencias) return;

        try {
            const res = await fetch('backend/tendencias.php');
            if (!res.ok) return;
            const datos = await res.json();
            if (!datos.success || !Array.isArray(datos.tendencias)) return;

            const h3 = contenedorTendencias.querySelector('h3');
            contenedorTendencias.innerHTML = '';
            if (h3) contenedorTendencias.appendChild(h3);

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
            console.error('Error al cargar tendencias en notificaciones:', err);
        }
    }

    async function cargarNotificaciones(filtro) {
        filtroActual = filtro === 'menciones' ? 'menciones' : 'todas';
        actualizarBotonesFiltro();

        if (contenedorTodas && contenedorMenciones) {
            contenedorTodas.classList.toggle('oculto', filtroActual === 'menciones');
            contenedorMenciones.classList.toggle('oculto', filtroActual !== 'menciones');
        }

        const destino = filtroActual === 'menciones' ? contenedorMenciones : contenedorTodas;
        if (!destino) return;

        try {
            const res = await fetch(`backend/cargar_notificaciones.php?filtro=${encodeURIComponent(filtroActual)}`);
            if (res.status === 401) {
                window.location.replace('iniciosesion.html');
                return;
            }

            const datos = await res.json();
            if (!res.ok || !datos.success) return;

            destino.innerHTML = '';

            if (!datos.notificaciones || datos.notificaciones.length === 0) {
                const vacio = document.createElement('p');
                vacio.className = 'noti-vacio';
                vacio.textContent = filtroActual === 'menciones'
                    ? 'No tienes menciones todavía.'
                    : 'No tienes notificaciones todavía.';
                destino.appendChild(vacio);
                return;
            }

            datos.notificaciones.forEach(function (n) {
                destino.appendChild(crearTarjetaNotificacion(n));
            });
        } catch (err) {
            console.error('Error al cargar notificaciones:', err);
        }
    }

    if (btnTodas) {
        btnTodas.addEventListener('click', function () {
            cargarNotificaciones('todas');
        });
    }

    if (btnMenciones) {
        btnMenciones.addEventListener('click', function () {
            cargarNotificaciones('menciones');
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

    cargarNotificaciones('todas');
    cargarTendencias();
})();