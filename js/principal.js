/* ==========================================================
   PRINCIPAL.JS - Lógica de la página principal (feed)
   Archivo HTML: tikrayprinc.html

   (Todavía no hay base de datos: al recargar la página
   los posts nuevos y los likes se pierden.)
   ========================================================== */

const formPost = document.getElementById('form-post');
const cajaTexto = document.getElementById('caja-texto');
const contador = document.getElementById('contador');
const botonPublicar = document.getElementById('boton-publicar');
const botonPostear = document.getElementById('boton-postear');
const listaPosts = document.getElementById('lista-posts');
const buscador = document.getElementById('buscador');

// Máximo de caracteres por post
const MAXIMO = 280;


// Cuenta los caracteres al escribir un post.
function actualizarContador() {
    const quedan = MAXIMO - cajaTexto.value.length;
    contador.textContent = quedan;

    // Colores: aviso cuando quedan 20 o menos, límite cuando llega a 0
    contador.classList.toggle('aviso', quedan <= 20 && quedan > 0);
    contador.classList.toggle('limite', quedan === 0);

    // El botón solo se activa si hay algo escrito
    botonPublicar.disabled = cajaTexto.value.trim() === '';
}


// Publica el post nuevo arriba de la lista.
function crearPost(texto, autor, postId, opciones = {}) {
    const post = document.createElement('article');
    post.className = 'post';

    const tiempo = opciones.tiempo || "ahora";
    const likes = Number(opciones.totalLikes ?? 0);
    const comentarios = Number(opciones.totalComentarios ?? 0);
    const liked = Boolean(opciones.liked);
    const usuarioId = opciones.usuarioId;

    post.innerHTML = `
        <img class="avatar" alt="" width="40" height="40">
        <div class="post-cuerpo">
            <div class="post-datos">
                <span class="nombre"></span>
                <span class="usuario"></span>
                <span class="tiempo">· ahora</span>
            </div>
            <p class="post-texto"></p>
            <div class="post-botones">
                <button type="button" class="boton-accion">💬 ${comentarios}</button>
                <button type="button" class="boton-accion">🔁</button>
                <button type="button" class="boton-accion boton-like${liked ? ' activo' : ''}" data-id="">❤️ <span class="numero-likes">${likes}</span></button>
            </div>
        </div>
    `;

    const nombreEl = post.querySelector(".nombre");
    if (usuarioId){
        const enlace = document.createElement("a");
        enlace.href = `tikrayperfil.html?id=${encodeURIComponent(usuarioId)}`;
        enlace.textContent = autor;
        nombreEl.appendChild(enlace);
    }else
        nombreEl.textContent = autor;

    const imgAvatar = post.querySelector(".avatar");
    if (imgAvatar) {
        imgAvatar.src = opciones.avatar || "img/jose_torres.jpg";
        imgAvatar.alt = autor ? `Avatar de ${autor}` : "Avatar";
    }

    post.querySelector(".usuario").textContent = `@${autor}`;
    post.querySelector(".tiempo").textContent = `· ${tiempo}`;
    post.querySelector(".post-texto").textContent = texto;

    const botonLike = post.querySelector('.boton-like');
    if (botonLike && postId)
        botonLike.dataset.id = postId;

    return post;
}

async function cargarPostsReales(){
    if (!listaPosts)
        return;

    try{
        const respuesta = await fetch("backend/cargar_feed.php");

        if (respuesta.status === 401){
            window.location.replace("iniciosesion.html");
            return;
        }

        const datos = await respuesta.json();
        if (!respuesta.ok || !datos.success)
            return

        listaPosts.innerHTML = "";

        if (!datos.posts || datos.posts.length=== 0){
            const vacio = document.createElement("p");
            vacio.className = "post-texto";
            vacio.style.padding = "20px";
            vacio.textContent = "Todavía no hay publicaciones";
            listaPosts.appendChild(vacio);
            return;
        }

        datos.posts.forEach(function (p){
            listaPosts.appendChild(
                crearPost(p.texto, p.autor, p.id, {
                    tiempo: p.tiempo,
                    totalLikes: p.total_likes,
                    totalComentarios: p.total_comentarios,
                    liked: p.liked,
                    usuarioId: p.usuario_id,
                    avatar: p.avatar
                })
            );
        });
    }catch (error){
        console.error("Error al cargar los posts: ", error);
    }
}

async function publicar(evento) {
    evento.preventDefault(); // evita que se recargue la página

    const texto = cajaTexto.value.trim();
    if (texto === '') {
        return;
    }

    botonPublicar.disabled = true;

    try{
        const datos = new FormData(formPost);
        datos.set("texto", texto);

        const respuesta = await fetch("backend/procesar_post.php", {
            method: "POST",
            body: datos
        })

        const resultado = await respuesta.json();

        if(!respuesta.ok || !resultado.success){
            alert(resultado.message || "No se pudo publicar el post");
            actualizarContador();
            return;
        }

        const autorReal = resultado.autor || "usuario";
        listaPosts.prepend(crearPost(texto, autorReal, resultado.post_id));
        cajaTexto.value = '';
        actualizarContador();
    }catch(error){
        console.error("Error al publicar: ", error);
        alert("Error de conexión con el servidor");
        actualizarContador();
    }
}

// Da y quita me gusta.
async function darLike(botonLike) {
    const postId = botonLike.dataset.id;
    const numero = botonLike.querySelector('.numero-likes');
    
    //Si es un post de ejemplo sin BD, solo alterna visualmente
    if (!postId){
        let likes = Number(numero.textContent);
        if (botonLike.classList.contains('activo')) { //Ya tenía like: se lo quitamos
            botonLike.classList.remove('activo');
            likes = likes - 1;
        }else{ //No tenía like: se lo ponemos
            botonLike.classList.add('activo');
            likes = likes + 1;
        }
        numero.textContent = likes;
        return;
    }

    botonLike.disabled = true; //Bloqueo temporal del botonpara procesar el like
    try{
        const formData = new FormData();
        formData.append("post_id", postId);

        const respuesta = await fetch("backend/dar_like.php",{
            method: "POST",
            body: formData
        });

        if (respuesta.status === 401){
            window.location.replace("iniciosesion.html");
            return;
        }

        const resultado = await respuesta.json();
        if(!respuesta.ok || !resultado.success){
            alert(resultado.message || "No se pudo actualizar el me gusta");
            return;
        }

        botonLike.classList.toggle("activo", Boolean(resultado.liked));
        numero.textContent = Number(resultado.total_likes);
    }catch (error){
        console.error("Error al dar like: ", error);
        alert("Error de conexión con el servidor");
    }finally{
        botonLike.disabled = false;
    }
}

//  Filtra los posts con el buscador.
function buscarPosts() {
    const palabra = buscador.value.trim().toLowerCase();
    const posts = listaPosts.querySelectorAll('.post');

    posts.forEach(function (post) {
        const texto = (post.querySelector(".post-texto")?.textContent || "").toLowerCase();
        const nombre = (post.querySelector(".nombre")?.textContent || "").toLowerCase();
        const usuario = (post.querySelector(".usuario")?.textContent || "").toLowerCase();

        const coincide = 
            palabra === "" ||
            texto.includes(palabra) ||
            nombre.includes(palabra) ||
            usuario.includes(palabra);

        // Si no coincide con lo que se busca, se esconde
        post.classList.toggle('oculto', !coincide);
    });
}

// Eventos
cajaTexto.addEventListener('input', actualizarContador);
formPost.addEventListener('submit', publicar);
buscador.addEventListener('input', buscarPosts);

// Un solo evento para todos los corazones (también los de posts nuevos)
listaPosts.addEventListener('click', function (evento) {
    const botonLike = evento.target.closest('.boton-like');
    if (botonLike) {
        darLike(botonLike);
    }
});

// Dejar el contador listo al abrir la página
actualizarContador();
// Al abrir, reemplaza los posts estáticos por los reales
cargarPostsReales();
