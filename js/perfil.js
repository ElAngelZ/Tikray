/* ==========================================================
   PERFIL.JS - Lógica de perfil (seguir/dejar de seguir)
   Backend: backend/seguir.php
   ========================================================== */

const btnSeguir = document.getElementById('btn-seguir');

if (btnSeguir) {
    btnSeguir.addEventListener('click', async () => {
        const userId = btnSeguir.dataset.userId;
        const csrfToken = document.querySelector('meta[name="csrf"]').content;
        const siguiendo = btnSeguir.classList.contains('siguiendo');

        try {
            const resp = await fetch('seguir.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    seguido_id: parseInt(userId),
                    accion: siguiendo ? 'dejar' : 'seguir',
                    csrf: csrfToken
                })
            });

            const data = await resp.json();

            if (data.ok) {
                btnSeguir.classList.toggle('siguiendo');
                btnSeguir.textContent = data.siguiendo ? 'Siguiendo' : 'Seguir';
            } else {
                alert('Error: ' + data.error);
            }
        } catch (e) {
            console.error(e);
            alert('Error de conexión');
        }
    });
}