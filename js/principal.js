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
function crearPost(texto, autor, postId) {
    const post = document.createElement('article');
    post.className = 'post';

    post.innerHTML = `
        <div class="avatar"></div>
        <div class="post-cuerpo">
            <div class="post-datos">
                <span class="nombre"></span>
                <span class="usuario"></span>
                <span class="tiempo">· ahora</span>
            </div>
            <p class="post-texto"></p>
            <div class="post-botones">
                <button type="button" class="boton-accion">💬</button>
                <button type="button" class="boton-accion">🔁</button>
                <button type="button" class="boton-accion boton-like" data-id="">❤️ <span class="numero-likes">0</span></button>
            </div>
        </div>
    `;

    // textContent (y no innerHTML) para que nadie pueda meter código en su post
    post.querySelector(".nombre").textContent = autor;
    post.querySelector(".usuario").textContent = `@${autor}`;
    post.querySelector('.post-texto').textContent = texto;

    const botonLike = post.querySelector('.boton-like');
    if (botonLike && postId){
        botonLike.dataset.id = postId;
    }

    return post;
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
function darLike(botonLike) {
    const numero = botonLike.querySelector('.numero-likes');
    let likes = Number(numero.textContent);

    if (botonLike.classList.contains('activo')) {
        // Ya tenía like: se lo quitamos
        botonLike.classList.remove('activo');
        likes = likes - 1;
    } else {
        // No tenía like: se lo ponemos
        botonLike.classList.add('activo');
        likes = likes + 1;
    }

    numero.textContent = likes;
}


//  Filtra los posts con el buscador.
function buscarPosts() {
    const palabra = buscador.value.trim().toLowerCase();
    const posts = listaPosts.querySelectorAll('.post');

    posts.forEach(function (post) {
        const textoDelPost = post.textContent.toLowerCase();
        const coincide = textoDelPost.includes(palabra);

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
