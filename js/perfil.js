/* ==========================================================
   PERFIL.JS - Carga el usuario real y sus posts en el perfil
   Archivo HTML: tikrayperfil.html
   Archivo PHP:  backend/perfil.php
   ========================================================== */

const nombrePerfil = document.querySelector(".nombre-perfil");
const usuarioPerfil = document.querySelector(".usuario-perfil");
const bioPerfil = document.querySelector(".bio-perfil");
const avatarPerfil = document.querySelector(".avatar-perfil");
const publicacionesCont = document.querySelector(".publicaciones_cont");
const perfilPrincipal = document.querySelector(".perfil_principal");

const btnSeguir = document.getElementById("btnSeguir");
const btnCambiarAvatar = document.getElementById("btnCambiarAvatar");
const inputAvatar = document.getElementById("inputAvatar");
const contadorSeguidos = document.getElementById("contador-seguidos");
const contadorSeguidores = document.getElementById("contador-seguidores");

let perfilActualId = null;

const botonesTabs = document.querySelectorAll(".contenido button");
const contenedores = {
    publicaciones: document.querySelector(".publicaciones_cont"),
    compartidos: document.querySelector(".compartidos_cont"),
    me_gusta: document.querySelector(".me_gusta_cont"),
};

function mostrarTab(nombreTab){
    Object.entries(contenedores).forEach(function ([clave, el]){
        if(el){
            el.classList.toggle("oculto", clave !== nombreTab);
        }
    });
}

function renderizarBotonSeguir(esMio, siguiendo) {
    if (!btnSeguir) return;

    if (esMio) {
        btnSeguir.classList.add("oculto");
        return;
    }

    btnSeguir.classList.remove("oculto");
    btnSeguir.classList.toggle("siguiendo", Boolean(siguiendo));
    btnSeguir.textContent = siguiendo ? "Siguiendo" : "Seguir";
}

function actualizarMetricasSeguidores(totalSeguidos, totalSeguidores) {
    if (contadorSeguidos) {
        contadorSeguidos.innerHTML = `<strong>${Number(totalSeguidos)}</strong> Seguidos`;
    }
    if (contadorSeguidores) {
        contadorSeguidores.innerHTML = `<strong>${Number(totalSeguidores)}</strong> Seguidores`;
    }
}

function crearTarjetaPost(post){
    const article = document.createElement("article");
    article.className = "post";

    const likeActivo = post.liked ? " activo" : "";
    const repostActivo = post.reposted ? " activo" : "";
    const totalReposts = Number(post.total_reposts ?? 0);

    article.innerHTML = `
        <img class="avatar" alt="" width="40" height="40">
        <div class="post-cuerpo">
            <div class="post-datos">
                <span class="nombre"></span>
                <span class="usuario"></span>
                <span class="tiempo"></span>
            </div>
            <p class="post-texto"></p>
            <div class="post-botones">
                <button type="button" class="boton-accion">💬 ${post.total_comentarios}</button>
                <button type="button" class="boton-accion boton-repost${repostActivo}" data-id="${post.id}">🔁 <span class="numero-reposts">${totalReposts}</span></button>
                <button type="button" class="boton-accion boton-like${likeActivo}" data-id="${post.id}">❤️ <span class="numero-likes">${post.total_likes}</span></button>
            </div>
        </div>
    `;

    const imgAvatar = article.querySelector(".avatar");
    if (imgAvatar) {
        imgAvatar.src = post.avatar || "img/jose_torres.jpg";
        imgAvatar.alt = post.autor ? `Avatar de ${post.autor}` : "Avatar";
    }
    
    article.querySelector(".nombre").textContent = post.autor;
    article.querySelector(".usuario").textContent = `@${post.autor}`;
    article.querySelector('.tiempo').textContent = `· ${post.tiempo}`;
    article.querySelector(".post-texto").textContent = post.texto;

    return article;
}

function pintarListaPosts(contenedor, listaPosts, mensajeVacio) {
    if (!contenedor) return;

    contenedor.innerHTML = "";
    if (!listaPosts || listaPosts.length === 0) {
        const vacio = document.createElement("p");
        vacio.className = "post-texto";
        vacio.style.padding = "20px";
        vacio.textContent = mensajeVacio;
        contenedor.appendChild(vacio);
        return;
    }

    listaPosts.forEach(function (post) {
        contenedor.appendChild(crearTarjetaPost(post));
    });
}

async function cargarPerfil(){
    // Permite abrir ?id=3 si visitas otro perfil desde un enlace
    const params = new URLSearchParams(window.location.search);
    const idParam = params.get("id");
    const url = idParam
        ? `backend/perfil.php?id=${encodeURIComponent(idParam)}`
        : 'backend/perfil.php';

    try {
        const respuesta = await fetch(url);

        if (respuesta.status === 401) {
            window.location.href = 'iniciosesion.html';
            return;
        }

        const datos = await respuesta.json();

        if (!respuesta.ok || !datos.success) {
            nombrePerfil.textContent = datos.message || 'Usuario no encontrado';
            usuarioPerfil.textContent = '';
            return;
        }

        const { perfil, posts, likes, reposts, es_mio, siguiendo } = datos;

        perfilActualId = perfil.id;
        // 1. Pintar datos reales del usuario
        nombrePerfil.textContent = es_mio ? `${perfil.usuario} (tú)` : perfil.usuario;
        if (avatarPerfil) {
            avatarPerfil.src = perfil.avatar || "img/jose_torres.jpg";
            avatarPerfil.alt = perfil.usuario ? `Avatar de ${perfil.usuario}` : "Avatar";
        }
        if (btnCambiarAvatar) {
            btnCambiarAvatar.classList.toggle("oculto", !es_mio);
        }
        usuarioPerfil.textContent = `@${perfil.usuario}`;
        bioPerfil.textContent = `Miembro desde ${perfil.desde} · ${perfil.total_posts} posts · ${perfil.likes_recibidos} me gusta recibidos`;
        document.title = `@${perfil.usuario} - Tikray`;
        actualizarMetricasSeguidores(perfil.total_seguidos, perfil.total_seguidores);
        renderizarBotonSeguir(es_mio, siguiendo);

        // 2. Pintar publicaciones reales
        pintarListaPosts(publicacionesCont, posts, "Este usuario todavía no ha publicado nada");
        // Pintar compartidos o reposts
        pintarListaPosts(contenedores.compartidos, reposts, "Todavía no hay publicaciones compartidas");
        // Pintar la pestaña "Me gusta" con `likes`
        pintarListaPosts(contenedores.me_gusta, likes, "Todavía no hay publicaciones con me gusta");
    } catch (error) {
        console.error('Error al cargar el perfil:', error);
        nombrePerfil.textContent = 'Error de conexión';
    } 
}

// Manejar clics en .boton-like y .boton-repost dentro del perfil
if (perfilPrincipal) {
    perfilPrincipal.addEventListener("click", async function (evento) {
        const botonLike = evento.target.closest(".boton-like");
        if (botonLike && botonLike.dataset.id) {
            botonLike.disabled = true;
            try {
                const formData = new FormData();
                formData.append("post_id", botonLike.dataset.id);

                const respuesta = await fetch("backend/dar_like.php", {
                    method: "POST",
                    body: formData
                });

                if (respuesta.status === 401) {
                    window.location.href = "iniciosesion.html";
                    return;
                }

                const resultado = await respuesta.json();
                if (respuesta.ok && resultado.success) {
                    const estaActivo = Boolean(resultado.liked);
                    botonLike.classList.toggle("activo", estaActivo);
                    const numero = botonLike.querySelector(".numero-likes");
                    if (numero) {
                        numero.textContent = Number(resultado.total_likes);
                    }
                }
            } catch (error) {
                console.error("Error al actualizar el me gusta:", error);
            } finally {
                botonLike.disabled = false;
            }
            return;
        }

        const botonRepost = evento.target.closest(".boton-repost");
        if (botonRepost && botonRepost.dataset.id) {
            botonRepost.disabled = true;
            try {
                const formData = new FormData();
                formData.append("post_id", botonRepost.dataset.id);

                const respuesta = await fetch("backend/repost.php", {
                    method: "POST",
                    body: formData
                });

                if (respuesta.status === 401) {
                    window.location.href = "iniciosesion.html";
                    return;
                }

                const resultado = await respuesta.json();
                if (respuesta.ok && resultado.success) {
                    const estaReposteado = Boolean(resultado.reposted);
                    botonRepost.classList.toggle("activo", estaReposteado);
                    const numero = botonRepost.querySelector(".numero-reposts");
                    if (numero) {
                        numero.textContent = Number(resultado.total_reposts);
                    }
                }
            } catch (error) {
                console.error("Error al actualizar el repost:", error);
            } finally {
                botonRepost.disabled = false;
            }
        }
    });
} 

if (btnSeguir) {
    btnSeguir.addEventListener("click", async function () {
        if (!perfilActualId) return;

        btnSeguir.disabled = true;
        try {
            const formData = new FormData();
            formData.append("usuario_id", perfilActualId);

            const respuesta = await fetch("backend/seguir.php", {
                method: "POST",
                body: formData
            });

            if (respuesta.status === 401) {
                window.location.href = "iniciosesion.html";
                return;
            }

            const resultado = await respuesta.json();
            if (respuesta.ok && resultado.success) {
                renderizarBotonSeguir(false, Boolean(resultado.siguiendo));
                actualizarMetricasSeguidores(
                    resultado.total_seguidos,
                    resultado.total_seguidores
                );
            }
        } catch (error) {
            console.error("Error al actualizar seguimiento:", error);
        } finally {
            btnSeguir.disabled = false;
        }
    });
}

if (btnCambiarAvatar && inputAvatar) {
    btnCambiarAvatar.addEventListener("click", function () {
        inputAvatar.click();
    });

    inputAvatar.addEventListener("change", async function (evento) {
        const archivo = evento.target.files && evento.target.files[0];
        if (!archivo) return;

        btnCambiarAvatar.disabled = true;
        try {
            const formData = new FormData();
            formData.append("avatar", archivo);

            const respuesta = await fetch("backend/subir_avatar.php", {
                method: "POST",
                body: formData
            });

            if (respuesta.status === 401) {
                window.location.href = "iniciosesion.html";
                return;
            }

            const resultado = await respuesta.json();
            if (respuesta.ok && resultado.success && resultado.avatar) {
                if (avatarPerfil) {
                    avatarPerfil.src = resultado.avatar;
                }
                cargarPerfil();
            } else {
                console.error(resultado.message || "No se pudo actualizar el avatar");
            }
        } catch (error) {
            console.error("Error al subir el avatar:", error);
        } finally {
            btnCambiarAvatar.disabled = false;
            inputAvatar.value = "";
        }
    });
}

botonesTabs.forEach(function (boton){
    boton.addEventListener("click", function (){
        const claveTab = ["publicaciones", "compartidos", "me_gusta"]
            .find(function (nombre) {
                return boton.classList.contains(nombre);
            });

        if (claveTab) {
            mostrarTab(claveTab);
        }
    });
});

mostrarTab("publicaciones");
cargarPerfil();