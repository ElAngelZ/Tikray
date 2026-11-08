# Tikray (Red Social de Microblogging Estilo Twitter)

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?style=flat&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![JavaScript](https://img.shields.io/badge/JavaScript-ES6%2B-F7DF1E?style=flat&logo=javascript&logoColor=black)](https://developer.mozilla.org/en-US/docs/Web/JavaScript)

Una red social ligera de microblogging desarrollada con el stack **HTML, CSS, JavaScript, PHP y SQL**. Permite a los usuarios registrarse, compartir publicaciones cortas en tiempo real, interactuar mediante un sistema de *"Me gusta"* dinámico, seguir usuarios, comentar y consultar perfiles individuales.

Diseñado con un enfoque didáctico para demostrar la integración de bases de datos relacionales, manejo de sesiones de usuario, sentencias preparadas contra inyección SQL y peticiones asíncronas vía AJAX/Fetch.

---

## 🌟 Características Principales

- 🔐 **Autenticación Segura:** Registro e inicio de sesión con encriptación de contraseñas (`password_hash`) y control de sesiones PHP.
- 📰 **Feed Global:** Muro interactivo que carga los estados más recientes en orden cronológico inverso.
- ❤️ **Likes Dinámicos (AJAX):** Incremento y decremento de "Me gusta" sin necesidad de recargar la página mediante la API `fetch` de JavaScript.
- 👤 **Perfiles de Usuario:** Consulta de publicaciones específicas filtradas por autor, con sistema de seguidores.
- 💬 **Comentarios:** Respuestas a posts con notificaciones.
- 🔍 **Búsqueda:** Buscar posts y usuarios en tiempo real.
- 🔔 **Notificaciones:** Likes, comentarios y menciones en tiempo real.
- ⏱️ **Contador de Caracteres:** Validación de publicaciones en el frontend (280 chars).
- 🛡️ **Seguridad:** PDO Prepared Statements, CSRF tokens, XSS prevention, sesiones seguras.

---

## 🛠️ Tecnologías Utilizadas

- **Frontend:** HTML5, CSS3 (Flexbox + CSS Variables), JavaScript ES6+ (Fetch API)
- **Backend:** PHP 7.4+ / 8.x (Arquitectura procedural/modular)
- **Base de Datos:** MySQL / MariaDB
- **Servidor Recomendado:** Apache (vía XAMPP, WAMP, MAMP)

---

## 🗄️ Esquema de la Base de Datos

El sistema opera sobre 6 tablas principales:

```sql
-- 1. USUARIOS
CREATE TABLE usuarios (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario         VARCHAR(30)  NOT NULL UNIQUE,
    correo          VARCHAR(120) NOT NULL UNIQUE,
    contrasena_hash VARCHAR(255) NOT NULL,
    avatar_url      VARCHAR(255) NULL,
    creado_en       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- 2. POSTS
CREATE TABLE posts (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    texto      VARCHAR(280) NOT NULL,
    creado_en  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- 3. LIKES (PK compuesta: usuario_id + post_id)
CREATE TABLE likes (
    usuario_id INT UNSIGNED NOT NULL,
    post_id    INT UNSIGNED NOT NULL,
    creado_en  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (usuario_id, post_id),
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
);

-- 4. COMENTARIOS
CREATE TABLE comentarios (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id    INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED NOT NULL,
    texto      VARCHAR(280) NOT NULL,
    creado_en  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);

-- 5. SEGUIDORES
CREATE TABLE seguidores (
    seguidor_id INT UNSIGNED NOT NULL,
    seguido_id  INT UNSIGNED NOT NULL,
    creado_en   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (seguidor_id, seguido_id),
    FOREIGN KEY (seguidor_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (seguido_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    CHECK (seguidor_id != seguido_id)
);

-- 6. SESIONES
CREATE TABLE sesiones (
    token      CHAR(64)     PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    creado_en  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expira_en  DATETIME     NOT NULL,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);
```

---

## 📂 Estructura del Proyecto

```text
Tikray/
│
├── backend/
│   ├── conexion.php        # Conexión PDO + helpers (e(), csrf, session)
│   ├── login.php           # Login + Registro (JSON API)
│   ├── index.php           # Feed principal (requiere login)
│   ├── procesar_post.php   # Crear post (POST redirect)
│   ├── dar_like.php        # Like/Unlike AJAX endpoint
│   ├── buscar.php          # Buscar posts/usuarios AJAX
│   ├── notificaciones.php  # Notificaciones AJAX
│   ├── seguir.php          # Seguir/Dejar seguir AJAX
│   ├── menu.php            # Navbar compartida
│   ├── post_item.php       # Template post reutilizable
│   ├── perfil.php          # Perfil usuario + followers
│   └── logout.php          # Cerrar sesión
│
├── css/
│   └── style.css           # Estilos unificados (mobile-first, variables CSS)
│
├── js/
│   ├── login.js            # Login/Registro form handling
│   ├── principal.js        # Feed: contador, likes AJAX, búsqueda local
│   ├── buscar.js           # Explorar: búsqueda servidor + filtros
│   ├── notificaciones.js   # Notificaciones: tabs + polling
│   └── perfil.js           # Perfil: seguir/dejar seguir
│
├── img/                    # Avatares e imágenes
│   ├── alex.jpg
│   ├── jose_torres.jpg
│   ├── Grug.webp
│   └── avatar.png          # Avatar por defecto
│
├── index.html              # Redirección a backend/login.php
├── iniciosesion.html       # Login/Registro (HTML estático + JS)
├── tikray-search.html      # Explorar/Búsqueda
├── tikraynoti.html         # Notificaciones
├── tikray.sql              # Script completo BD + datos ejemplo
└── README.md               # Esta documentación
```

---

## 🚀 Instalación y Ejecución

### 1. Requisitos
- PHP 7.4+ con extensiones: `pdo_mysql`, `mbstring`, `json`
- MySQL / MariaDB 5.7+
- Apache (mod_rewrite opcional)

### 2. Base de Datos
```bash
# Opción A: phpMyAdmin → Import → tikray.sql
# Opción B: Línea de comandos
mysql -u root < tikray.sql
```

### 3. Configuración
Edita `backend/conexion.php` si tus credenciales MySQL son distintas:
```php
const DB_HOST = 'localhost';
const DB_NAME = 'tikray';
const DB_USER = 'root';
const DB_PASS = '';  // XAMPP default: sin contraseña
```

### 4. Servidor Web
Apunta el DocumentRoot de Apache a la carpeta `Tikray/` (o usa XAMPP/WAMP/MAMP).

```apache
# Ejemplo VirtualHost
<VirtualHost *:80>
    DocumentRoot "C:/xampp/htdocs/Tikray"
    DirectoryIndex index.html
    <Directory "C:/xampp/htdocs/Tikray">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

### 5. Acceso
- Abre `http://localhost/` → redirige a login
- Usuario de prueba: `joseph` / `123456`
- Usuario de prueba: `ana` / `123456`

---

## 🔐 Seguridad Implementada

| Medida | Implementación |
|--------|----------------|
| SQL Injection | PDO Prepared Statements en todas las queries |
| XSS | `htmlspecialchars()` en toda salida HTML (`e()` helper) |
| CSRF | Tokens por sesión (`csrf_token()` + `csrf_valido()`) |
| Session Fixation | `session_regenerate_id(true)` en login |
| Password Storage | `password_hash()` + `password_verify()` (bcrypt) |
| Session Cookie | `HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS |
| Rate Limiting | Pendiente (recomendado para producción) |

---

## 🔄 Flujo de Datos Principal

```
Usuario → iniciosesion.html (JS) → backend/login.php (JSON)
    ↓ login OK
backend/index.php → SELECT posts + JOIN usuarios + subqueries likes/comentarios
    ↓ Render HTML con post_item.php
Feed interactivo → principal.js → dar_like.php (AJAX) → UPDATE likes
    ↓
Perfil → perfil.php → seguidores + posts usuario
    ↓
Seguir → perfil.js → seguir.php (AJAX) → INSERT/DELETE seguidores
```

---

## 📝 Próximas Mejoras Sugeridas

- [ ] Rate limiting en login/registro (IP + usuario)
- [ ] Paginación / Infinite scroll en feed (actualmente LIMIT 50)
- [ ] Subida de avatares (multipart/form-data)
- [ ] Hashtags y menciones (@usuario) con links automáticos
- [ ] Notificaciones push (WebSockets / Server-Sent Events)
- [ ] Tests automatizados (PHPUnit + Jest)
- [ ] Docker Compose para despliegue fácil
- [ ] HTTPS + CSP Headers para producción
- [ ] Dark mode toggle (CSS variables ya preparadas)

---

## 👥 Equipo

- Miguel Delgado
- Christopher Flores
- Angel Guzman
- Cristopher Magdaleno
- Danlli Orduña

---

## 📄 Licencia

Proyecto educativo - Libre para uso académico y personal.