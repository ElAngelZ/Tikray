# Tikray - Plataforma Web de Microblogging

[![HTML5](https://img.shields.io/badge/HTML5-E34F26?style=flat&logo=html5&logoColor=white)](https://developer.mozilla.org/es/docs/Web/HTML)
[![CSS3](https://img.shields.io/badge/CSS3-1572B6?style=flat&logo=css3&logoColor=white)](https://developer.mozilla.org/es/docs/Web/CSS)
[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?style=flat&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![JavaScript](https://img.shields.io/badge/JavaScript-ES6%2B-F7DF1E?style=flat&logo=javascript&logoColor=black)](https://developer.mozilla.org/en-US/docs/Web/JavaScript)

**Tikray** es una aplicación web full-stack de microblogging inspirada en X/Twitter, desarrollada con **HTML5, CSS3, JavaScript (ES6+), PHP y MySQL**. Permite a los usuarios registrarse, publicar contenido, interactuar mediante *likes*, comentarios y *reposts*, seguir perfiles, explorar tendencias y recibir notificaciones en una interfaz responsiva con soporte para modo oscuro.

---

## 🌟 Características Principales

- 🔐 **Autenticación y Gestión de Sesiones:** Registro e inicio de sesión con contraseñas cifradas (`password_hash`), validación de estado de sesión (`estado_sesion.php`) y cierre seguro (`logout.php`).
- 📝 **Publicaciones e Interacción Social:** Creación y visualización dinámica del *feed* principal, sistema de *likes*, comentarios anidados y *reposts*.
- 👤 **Perfiles Personalizables:** Vista de perfil de usuario con carga y actualización de avatar (`subir_avatar.php`), listado de publicaciones propias y estadísticas de actividad.
- 🔍 **Búsqueda, Tendencias y Sugerencias:** Buscador en tiempo real, panel de tendencias (`tendencias.php`) y recomendaciones de usuarios a seguir (`sugerencias_seguir.php`).
- 🔔 **Centro de Notificaciones:** Alertas de actividad e interacciones recientes (`cargar_notificaciones.php`).
- 🌓 **Interfaz Adaptable y Modo Oscuro:** Diseño modular con hojas de estilo dedicadas por vista y alternancia de tema claro/oscuro (`modo-oscuro.js`).
- 🛡️ **Seguridad en Backend:** Consultas parametrizadas mediante **PDO Prepared Statements** para mitigar inyección SQL y control de acceso por sesión.

---

## 🛠️ Stack Tecnológico

| Capa | Tecnologías |
| :--- | :--- |
| **Frontend** | HTML5, CSS3 (Flexbox/Grid modular), JavaScript ES6+ (Fetch API / DOM) |
| **Backend** | PHP 7.4+ / 8.x (Arquitectura modular orientada a endpoints JSON/HTML) |
| **Base de Datos** | MySQL / MariaDB (`tikray.sql`) |
| **Entorno Local** | Apache + MySQL (XAMPP / WAMP / Laragon) |

---

## 📂 Estructura del Proyecto

```text
Tikray/
├── backend/                        # Lógica del servidor y endpoints PHP
│   ├── conexion.php                # Conexión a MySQL mediante PDO
│   ├── login.php                   # Registro e inicio de sesión
│   ├── logout.php                  # Cierre de sesión
│   ├── estado_sesion.php           # Verificación de sesión activa
│   ├── cargar_feed.php             # Obtención de publicaciones del feed
│   ├── procesar_post.php           # Creación de nuevas publicaciones
│   ├── post_item.php               # Renderizado/estructura de publicación
│   ├── dar_like.php                # Gestión de "Me gusta"
│   ├── repost.php                  # Gestión de reposts
│   ├── cargar_comentarios.php      # Lectura de comentarios
│   ├── procesar_comentario.php     # Creación de comentarios
│   ├── perfil.php                  # Datos y actividad del perfil
│   ├── subir_avatar.php            # Carga de imagen de perfil
│   ├── seguir.php                  # Gestión de seguidores/seguidos
│   ├── sugerencias_seguir.php      # Recomendaciones de cuentas
│   ├── buscar.php                  # Motor de búsqueda de usuarios/posts
│   ├── tendencias.php              # Cálculo de temas en tendencia
│   └── cargar_notificaciones.php   # Consulta de notificaciones
│
├── css/                            # Hojas de estilo por módulo
│   ├── login.css
│   ├── principal.css
│   ├── perfil.css
│   ├── search.css
│   └── notificaciones.css
│
├── js/                             # Lógica del cliente e interacción dinámica
│   ├── login.js
│   ├── principal.js
│   ├── perfil.js
│   ├── search.js
│   ├── notificaciones.js
│   ├── modo-oscuro.js
│   └── cerrar-sesion.js
│
├── img/                            # Recursos gráficos y avatares por defecto
├── index.html                      # Punto de entrada y redirección
├── iniciosesion.html               # Vista de acceso y registro
├── tikrayprinc.html                # Feed principal
├── tikrayperfil.html               # Vista de perfil de usuario
├── tikray-search.html              # Vista de búsqueda y tendencias
├── tikraynoti.html                 # Vista de notificaciones
├── tikray.sql                      # Script de creación e inicialización de la BD
├── Manual Tecnico Tikray.pdf                    # Documentación de arquitectura y despliegue
├── Manual de Usuario Tikray.pdf                 # Guía de uso para el usuario final
├── Manual de Pruebas de Software Tikray.pdf     # Casos y resultados de pruebas QA
└── README.md
```

---

## 🚀 Instalación y Ejecución Local (XAMPP)

1. **Clonar el repositorio** dentro del directorio público de tu servidor local (`htdocs` en XAMPP):
   ```bash
   git clone [https://github.com/ElAngelZ/Tikray.git](https://github.com/ElAngelZ/Tikray.git)
   ```
2. **Iniciar servicios:** Abre el panel de control de **XAMPP** e inicia los módulos **Apache** y **MySQL**.
3. **Importar la base de datos:**
   - Accede a `http://localhost/phpmyadmin`.
   - Crea una base de datos llamada `tikray` (cotejamiento `utf8mb4_unicode_ci`).
   - Selecciona la base de datos e importa el archivo `tikray.sql` ubicado en la raíz del proyecto.
4. **Configurar la conexión:**
   - Verifica en `backend/conexion.php` que las credenciales coincidan con tu entorno local (por defecto en XAMPP: servidor `localhost`, usuario `root`, contraseña vacía `""`, base de datos `tikray`).
5. **Abrir la aplicación:**
   - Navega en tu navegador a `http://localhost/Tikray/`.

---

## 📚 Documentación Complementaria

El repositorio incluye documentación detallada del ciclo de vida del software en la raíz del proyecto:

- **Manual Técnico (`Manual Tecnico Tikray.pdf`):** Arquitectura del sistema, diseño de base de datos, estructura de endpoints y requisitos de entorno.
- **Manual de Usuario (`Manual de Usuario Tikray.pdf`):** Guía paso a paso de registro, publicación, interacción y configuración de cuenta.
- **Manual de Pruebas de Software (`Manual de Pruebas de Software Tikray.pdf`):** Plan de pruebas funcionales, casos de prueba ejecutados y validación de módulos.

---

## 📄 Licencia

Este proyecto está bajo la **Licencia MIT** — consulta el archivo [LICENSE](LICENSE) para más detalles.

Desarrollado con fines académicos y de portafolio. Si reutilizas o adaptas parte del código, por favor otorga el crédito correspondiente al repositorio original.
