-- ==========================================================
--  TIKRAY - Base de datos (SOLO LOGIN)
--  Motor: MySQL / MariaDB (XAMPP)
--  Uso: importar desde phpMyAdmin o con:
--       mysql -u root < tikray.sql
--
--  Contiene: 1 tabla (usuarios) y datos de ejemplo.
--  Las tablas de publicaciones/likes/comentarios/sesiones
--  y la vista vista_posts se eliminaron a petición.
-- ==========================================================

-- Modo estricto: si un dato no cabe o no es válido, MySQL da ERROR
-- en vez de recortarlo en silencio.
SET SESSION sql_mode = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION';

-- Se borra la versión anterior para poder reimportar sin errores
-- (OJO: esto borra los datos que ya existieran en la base tikray).
DROP DATABASE IF EXISTS tikray;

CREATE DATABASE tikray
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE tikray;


-- ==========================================================
--  USUARIOS
--  Una fila por persona registrada.
--  - usuario y correo son UNIQUE: la base impide duplicados.
--  - contrasena_hash guarda la contraseña CIFRADA (password_hash
--    de PHP). Nunca se guarda la contraseña real.
-- ==========================================================
CREATE TABLE usuarios (
    id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario         VARCHAR(30)  NOT NULL UNIQUE,
    correo          VARCHAR(120) NOT NULL UNIQUE,
    contrasena_hash VARCHAR(255) NOT NULL,
    creado_en       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;


-- ==========================================================
--  DATOS DE EJEMPLO
--  Contraseña de los dos usuarios de prueba: 123456
--  (guardada cifrada, por eso se ve rara)
-- ==========================================================
INSERT INTO usuarios (usuario, correo, contrasena_hash) VALUES
('joseph', 'joseph@tikray.com', '$2y$10$kbAjWBxEwgetOMWqmks5Z.dFmdiBg9p1t.okSCPjqzuoxV2ucqiMG'),
('ana',    'ana@tikray.com',    '$2y$10$JSX4Z4JbAAYyLBoWVztkiuyu8mNwn2oOPUJqzf5XG3vv2n1abP9l2');
