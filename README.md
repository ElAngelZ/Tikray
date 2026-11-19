# Tikray (Red Social de Microblogging Estilo Twitter)

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?style=flat&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![JavaScript](https://img.shields.io/badge/JavaScript-ES6%2B-F7DF1E?style=flat&logo=javascript&logoColor=black)](https://developer.mozilla.org/en-US/docs/Web/JavaScript)

Proyecto de **autenticación de usuarios** desarrollado con el stack **HTML, CSS, JavaScript, PHP y SQL**. Incluye registro e inicio de sesión con contraseña.

> Estado actual: la base de datos se redujo **solo a la tabla `usuarios`**. Los archivos del feed, likes y perfiles siguen en el repositorio, pero necesitan las tablas que se quitaron (`posts`, `likes`, `comentarios`, `sesiones`, `vista_posts`) para funcionar.

---

## 🌟 Características Principales

- 🔐 **Autenticación Segura:** Registro e inicio de sesión con `password_hash` y sesiones PHP (`$_SESSION`).
- 🛡️ **Seguridad:** Consultas con **PDO Prepared Statements** para prevenir inyección SQL.
- 🗄️ **BD mínima:** Una sola tabla `usuarios`, sin dependencias de publicaciones.

---

## Módulos y Funcionalidades Principales

**Sistema de Autenticación (PHP + SQL):**
Formulario de registro que guarda los datos usando sentencias preparadas (PDO) y contraseñas cifradas. Inicio de sesión con validación de sesiones en PHP (`$_SESSION`) para proteger las páginas privadas.

**Fuera de alcance temporal:** feed, likes, comentarios y perfiles (sus tablas fueron eliminadas de `tikray.sql`).

---

## 🛠️ Tecnologías Utilizadas

- **Frontend:** HTML5, CSS3 (Flexbox), JavaScript ES6+
- **Backend:** PHP 7.4+ / 8.x (Arquitectura procedural/modular)
- **Base de Datos:** MySQL
- **Servidor Recomendado:** Apache (vía XAMPP o WAMP)

---

## 🗄️ Esquema de la Base de Datos

Una sola tabla, usada por el login:

```sql
CREATE TABLE usuarios (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario         VARCHAR(30)  NOT NULL UNIQUE,
    correo          VARCHAR(120) NOT NULL UNIQUE,
    contrasena_hash VARCHAR(255) NOT NULL,
    creado_en       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;
```

`conexion.php` apunta a la base `tikray` y usa exactamente estos campos (`id`, `usuario`, `correo`, `contrasena_hash`).
---

## 📂 Estructura del Proyecto
```text
Tikray/
│
├── backend/
│   ├── conexion.php        # Conexión a MySQL mediante PDO
│   ├── login.php           # Procesamiento de autenticación y registro
│   ├── index.php           # Feed (requiere tablas eliminadas)
│   ├── procesar_post.php   # Posts (requiere tablas eliminadas)
│   ├── dar_like.php        # Likes (requiere tablas eliminadas)
│   ├── menu.php
│   ├── perfil.php          # Perfil (requiere tablas eliminadas)
│   ├── post_item.php       # Posts (requiere tablas eliminadas)
│   └── logout.php
│
├── css/
│   ├── login.css
│   └── principal.css
│
├── js/
│   ├── login.js
│   └── principal.js
├── img/                    #Carpeta para imagenes
│   ├── alex.jpg
│   ├── jose_torres.jpg
│   └── Grug.webp
│
├── index.html              # Puente de redireccionamiento
├── iniciosesion.html       # Primer pagina mostrada, para log in
├── tikrayprinc.html        # Pagina principal
├── tikray-search           # Pagina de busqueda
├── tikraynoti.html         # Pagina de notificaciones
├── tikray.sql              # BD mínima: solo la tabla usuarios
└── README.md               # Documentación
