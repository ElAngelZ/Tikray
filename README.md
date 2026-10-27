# Red Social de Microblogging (Estilo Twitter / X)

[![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?style=flat&logo=php&logoColor=white)](https://www.php.net/)
[![MySQL](https://img.shields.io/badge/MySQL-8.0-4479A1?style=flat&logo=mysql&logoColor=white)](https://www.mysql.com/)
[![JavaScript](https://img.shields.io/badge/JavaScript-ES6%2B-F7DF1E?style=flat&logo=javascript&logoColor=black)](https://developer.mozilla.org/en-US/docs/Web/JavaScript)

Una red social ligera de microblogging desarrollada con el stack **HTML, CSS, JavaScript, PHP y SQL**. Permitirá a los usuarios registrarse, compartir publicaciones cortas en tiempo real, interactuar mediante un sistema de *"Me gusta"* dinámico y consultar perfiles individuales.

Diseñado con un enfoque didáctico para demostrar la integración de bases de datos relacionales, manejo de sesiones de usuario, sentencias preparadas contra inyección SQL y peticiones asíncronas vía AJAX/Fetch?.

---

## 🌟 Características Principales

- 🔐 **Autenticación Segura:** Registro e inicio de sesión con encriptación de contraseñas (`password_hash`) y control de sesiones PHP.
- 📰 **Feed Global:** Muro interactivo que carga los estados más recientes en orden cronológico inverso.
- ❤️ **Likes Dinámicos (AJAX):** Incremento y decremento de "Me gusta" sin necesidad de recargar la página mediante la API `fetch` de JavaScript.
- 👤 **Perfiles de Usuario:** Consulta de publicaciones específicas filtradas por autor.
- ⏱️ **Contador de Caracteres:** Validación de publicaciones en el frontend usando JavaScript.
- 🛡️ **Seguridad:** Consultas a la base de datos implementadas con **PDO Prepared Statements** para prevenir inyecciones SQL.

---

## 🛠️ Tecnologías Utilizadas

- **Frontend:** HTML5, CSS3 (Flexbox), JavaScript ES6+
- **Backend:** PHP 7.4+ / 8.x (Arquitectura procedural/modular)
- **Base de Datos:** MySQL
- **Servidor Recomendado:** Apache (vía XAMPP o WAMP)

---

## 🗄️ Esquema de la Base de Datos

El sistema opera sobre dos tablas principales con relación `1:N` (*Un usuario puede tener muchas publicaciones*):

```sql
CREATE DATABASE IF NOT EXISTS devstream;
USE devstream;

-- Tabla de Usuarios
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre_usuario VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    fecha_registro TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabla de Publicaciones
CREATE TABLE publicaciones (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    contenido VARCHAR(280) NOT NULL,
    likes INT DEFAULT 0,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
);
