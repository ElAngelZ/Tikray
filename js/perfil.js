/* ==========================================================
   PERFIL.JS - Carga el usuario real y sus posts en el perfil
   Archivo HTML: tikrayperfil.html
   Archivo PHP:  backend/perfil.php
   ========================================================== */

const nombrePerfil = document.querySelector(".nombre-perfil");
const usuarioPerfil = document.querySelector(".usuario-perfil");
const bioPerfil = document.querySelector(".bio-perfil");
const publicacionesCont = document.querySelector(".publicaciones_cont");

const botonesTabs = document.querySelectorAll(".contenido button");
const contenedores = {
    publicaciones: document.querySelector(".publicaciones_cont"),
    compartidos: document.querySelector(".compartidos_cont"),
    multimedia: document.querySelector(".multimedia_cont"),
    me_gusta: document.querySelector(".me_gusta_cont"),
};

function mostrarTab(nombreTab){
    Object.entries(contenedores).forEach(function ([clave, el]){
        if(el){
            el.classList.toggle("oculto", clave !== nombreTab);
        }
    });
}

function crearTarjetaPost(post){
    const article = document.createElement("article");
    article.className = "post";

    const activo = post.liked ? " activo" : "";

    article.innerHTML = `
        <div class="avatar"></div>
        <div class="post-cuerpo">
            <div class="post-datos">
                <span class="nombre"></span>
                <span class="usuario"></span>
                <span class="tiempo"></span>
            </div>
            <p class="post-texto"></p>
            <div class="post-botones">
                <button type="button" class="boton-accion">💬 ${post.total_comentarios}</button>
                <button type="button" class="boton-accion">🔁</button>
                <button type="button" class="boton-accion boton-like${activo}" data-id="${post.id}">❤️ <span class="numero-likes">${post.total_likes}</span></button>
            </div>
        </div>
    `;

    article.querySelector(".nombre").textContent = post.autor;
    article.querySelector(".usuario").textContent = `@${post.autor}`;
    article.querySelector('.tiempo').textContent = `· ${post.tiempo}`;
    article.querySelector(".post-texto").textContent = post.texto;

    return article;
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

        const { perfil, posts, es_mio } = datos;

        // 1. Pintar datos reales del usuario
        nombrePerfil.textContent = es_mio ? `${perfil.usuario} (tú)` : perfil.usuario;
        usuarioPerfil.textContent = `@${perfil.usuario}`;
        bioPerfil.textContent = `Miembro desde ${perfil.desde} · ${perfil.total_posts} posts · ${perfil.likes_recibidos} me gusta recibidos`;
        document.title = `@${perfil.usuario} - Tikray`;

        // 2. Pintar publicaciones reales
        publicacionesCont.innerHTML = '';
        if (!posts || posts.length === 0) {
            const vacio = document.createElement('p');
            vacio.className = 'post-texto';
            vacio.style.padding = '20px';
            vacio.textContent = 'Este usuario todavía no ha publicado nada.';
            publicacionesCont.appendChild(vacio);
        } else {
            posts.forEach(function (post) {
                publicacionesCont.appendChild(crearTarjetaPost(post));
            });
        }
    } catch (error) {
        console.error('Error al cargar el perfil:', error);
        nombrePerfil.textContent = 'Error de conexión';
    } 
}

botonesTabs.forEach(function (boton){
    boton.addEventListener("click", function (){
        mostrarTab(boton.className.trim());
    });
});

mostrarTab("publicaciones");
cargarPerfil();