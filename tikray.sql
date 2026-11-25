-- ==========================================================
--  TIKRAY - Base de datos
--  Motor: MySQL / MariaDB (XAMPP)
--  Uso: importar desde phpMyAdmin o con:
--       mysql -u root < tikray.sql
--
--  Contiene: 5 tablas, 1 vista y datos de ejemplo.
-- ==========================================================

-- Modo estricto: si un dato no cabe o no es válido, MySQL da ERROR
-- en vez de recortarlo en silencio. Va aquí para que el script se
-- comporte igual en cualquier computadora, aunque el servidor no lo
-- tenga configurado así.
SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION';

-- Se borra la versión anterior para poder reimportar sin errores
-- (OJO: esto borra los datos que ya existieran en la base tikray)
--DROP DATABASE IF EXISTS tikray;

CREATE DATABASE tikray
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE tikray;


-- ==========================================================
--  1. USUARIOS
--  Una fila por persona registrada.
--  - usuario y correo son UNIQUE: la base impide duplicados.
--  - contrasena_hash guarda la contraseña CIFRADA (password_hash
--    de PHP, 60 caracteres). Nunca se guarda la contraseña real.
-- ==========================================================
CREATE TABLE usuarios (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario         VARCHAR(30)  NOT NULL UNIQUE,
    avatar          VARCHAR(255) NULL DEFAULT NULL,
    correo          VARCHAR(120) NOT NULL UNIQUE,
    contrasena_hash VARCHAR(255) NOT NULL,
    creado_en       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;

-- ==========================================================
--  2. POSTS
--  Cada publicación pertenece a un usuario.
--  - usuario_id es LLAVE FORÁNEA: no se puede crear un post de
--    un usuario que no existe.
--  - ON DELETE CASCADE: si se borra el usuario, se borran sus
--    posts automáticamente (no quedan posts huérfanos).
--  - VARCHAR(280) respeta el límite del cuadro de texto.
-- ==========================================================
CREATE TABLE posts (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT UNSIGNED NOT NULL,
    texto      VARCHAR(280) NOT NULL,
    creado_en  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_posts_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON DELETE CASCADE,

    INDEX idx_posts_fecha (creado_en)
) ENGINE = InnoDB;

-- ==========================================================
--  3. LIKES
--  Tabla intermedia entre usuarios y posts.
--  - LLAVE PRIMARIA COMPUESTA (usuario_id, post_id): la base
--    impide que la misma persona dé like dos veces al mismo post.
--  - No necesita id propio: los dos campos juntos ya identifican
--    la fila.
-- ==========================================================
CREATE TABLE likes (
    usuario_id INT UNSIGNED NOT NULL,
    post_id    INT UNSIGNED NOT NULL,
    creado_en  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (usuario_id, post_id),

    CONSTRAINT fk_likes_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON DELETE CASCADE,

    CONSTRAINT fk_likes_post
        FOREIGN KEY (post_id) REFERENCES posts (id)
        ON DELETE CASCADE
) ENGINE = InnoDB;

-- ==========================================================
--  4. COMENTARIOS
--  Respuestas a un post (botón 💬 del feed).
-- ==========================================================
CREATE TABLE comentarios (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    post_id    INT UNSIGNED NOT NULL,
    usuario_id INT UNSIGNED NOT NULL,
    texto      VARCHAR(280) NOT NULL,
    creado_en  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_comentarios_post
        FOREIGN KEY (post_id) REFERENCES posts (id)
        ON DELETE CASCADE,

    CONSTRAINT fk_comentarios_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON DELETE CASCADE,

    INDEX idx_comentarios_post (post_id)
) ENGINE = InnoDB;

-- ==========================================================
--  5. SEGUIDORES
-- ==========================================================
CREATE TABLE seguidores (
    seguidor_id INT UNSIGNED NOT NULL,
    seguido_id  INT UNSIGNED NOT NULL,
    creado_en   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (seguidor_id, seguido_id),
    KEY idx_seguidores_seguido (seguido_id),

    CONSTRAINT fk_seguidores_seguidor
        FOREIGN KEY (seguidor_id) REFERENCES usuarios (id)
        ON DELETE CASCADE,

    CONSTRAINT fk_seguidores_seguido
        FOREIGN KEY (seguido_id) REFERENCES usuarios (id)
        ON DELETE CASCADE,

    CONSTRAINT chk_no_auto_seguir
        CHECK (seguidor_id <> seguido_id)
) ENGINE = InnoDB;

-- ==========================================================
--  6. REPOSTS
-- ==========================================================
CREATE TABLE reposts (
    usuario_id INT UNSIGNED NOT NULL,
    post_id    INT UNSIGNED NOT NULL,
    creado_en  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    PRIMARY KEY (usuario_id, post_id),
    KEY idx_reposts_post (post_id),

    CONSTRAINT fk_reposts_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON DELETE CASCADE,

    CONSTRAINT fk_reposts_post
        FOREIGN KEY (post_id) REFERENCES posts (id)
        ON DELETE CASCADE
) ENGINE = InnoDB;

-- ==========================================================
--  7. NOTIFICACIONES
-- ==========================================================
CREATE TABLE IF NOT EXISTS notificaciones (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_id  INT UNSIGNED NOT NULL,
    actor_id    INT UNSIGNED NOT NULL,
    tipo        ENUM('like', 'comentario', 'repost', 'seguir', 'mencion') NOT NULL,
    post_id     INT UNSIGNED NULL,
    leida       TINYINT(1)   NOT NULL DEFAULT 0,
    creado_en   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_notif_usuario_fecha (usuario_id, creado_en DESC),
    INDEX idx_notif_usuario_tipo (usuario_id, tipo),

    CONSTRAINT fk_notif_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
        ON DELETE CASCADE,

    CONSTRAINT fk_notif_actor
        FOREIGN KEY (actor_id) REFERENCES usuarios (id)
        ON DELETE CASCADE,

    CONSTRAINT fk_notif_post
        FOREIGN KEY (post_id) REFERENCES posts (id)
        ON DELETE CASCADE
) ENGINE = InnoDB;

-- ==========================================================
--  VISTA: vista_posts
--  Junta posts + autor + contadores en una sola "tabla virtual".
--  El PHP solo hace:  SELECT * FROM vista_posts;
--  y ya tiene todo lo que el feed necesita, sin escribir JOINs.
-- ==========================================================
CREATE OR REPLACE VIEW vista_posts AS
SELECT
    p.id,
    p.texto,
    p.creado_en,
    u.id        AS usuario_id,
    u.usuario   AS autor,
    u.avatar    AS autor_avatar,
    (SELECT COUNT(*) FROM likes       l WHERE l.post_id = p.id) AS total_likes,
    (SELECT COUNT(*) FROM comentarios c WHERE c.post_id = p.id) AS total_comentarios
FROM posts p
JOIN usuarios u ON u.id = p.usuario_id
ORDER BY p.creado_en DESC;


-- ==========================================================
--  DATOS DE EJEMPLO
--  Contraseña de los dos usuarios de prueba: 123456
--  (guardada cifrada, por eso se ve rara)
-- ==========================================================
INSERT INTO usuarios (usuario, correo, contrasena_hash) VALUES
('joseph', 'joseph@tikray.com', '$2y$10$kbAjWBxEwgetOMWqmks5Z.dFmdiBg9p1t.okSCPjqzuoxV2ucqiMG'),
('ana',    'ana@tikray.com',    '$2y$10$JSX4Z4JbAAYyLBoWVztkiuyu8mNwn2oOPUJqzf5XG3vv2n1abP9l2');

INSERT INTO posts (usuario_id, texto) VALUES
(1, '¿No se saben la nueva? Descongelaron un mamut y dicen que trae el virus del zombie. Ya empezó.'),
(2, 'Yo creo que deberíamos apoyar a los talentos mexicanos.');

INSERT INTO likes (usuario_id, post_id) VALUES
(2, 1),
(1, 2);

INSERT INTO comentarios (post_id, usuario_id, texto) VALUES
(1, 2, 'Chikilin es puto'),
(2, 1, 'Totalmente de acuerdo.');
