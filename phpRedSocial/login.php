<?php
require 'conexion.php';

// Si ya inició sesión, no tiene caso mostrar el login
if (usuario_logueado()) {
    header('Location: index.php');
    exit;
}

$error   = '';
$exito   = '';
$modo    = 'login';   // 'login' o 'registro' (para que la página abra en el modo correcto)
$usuario = '';
$correo  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion  = $_POST['accion'] ?? 'login';
    $usuario = trim($_POST['usuario'] ?? '');
    $correo  = trim($_POST['correo'] ?? '');
    $clave   = $_POST['contrasena'] ?? '';

    // ---------------- REGISTRO ----------------
    if ($accion === 'registro') {
        $modo = 'registro';

        if ($usuario === '' || $clave === '' || $correo === '') {
            $error = 'Completa todos los campos.';
        } elseif (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $usuario)) {
            $error = 'El usuario debe tener de 3 a 30 caracteres (letras, números o guion bajo).';
        } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 120) {
            $error = 'Escribe un correo válido.';
        } elseif (strlen($clave) <= 6) {
            $error = 'La contraseña debe tener más de 6 caracteres.';
        } else {
            try {
                $stmt = $pdo->prepare(
                    'INSERT INTO usuarios (usuario, correo, contrasena_hash)
                     VALUES (:usuario, :correo, :hash)'
                );
                $stmt->execute([
                    ':usuario' => $usuario,
                    ':correo'  => $correo,
                    ':hash'    => password_hash($clave, PASSWORD_DEFAULT), // contraseña cifrada
                ]);

                $exito  = '¡Cuenta creada! Ahora inicia sesión.';
                $modo   = 'login';
                $correo = '';
            } catch (PDOException $ex) {
                if ($ex->getCode() === '23000') { // violación de UNIQUE
                    $error = 'Ese usuario o correo ya está registrado.';
                } else {
                    error_log($ex->getMessage());
                    $error = 'Ocurrió un error. Intenta de nuevo.';
                }
            }
        }

    // ---------------- INICIO DE SESIÓN ----------------
    } else {
        if ($usuario === '' || $clave === '') {
            $error = 'Completa el usuario y la contraseña.';
        } else {
            $stmt = $pdo->prepare(
                'SELECT id, usuario, contrasena_hash FROM usuarios WHERE usuario = :usuario'
            );
            $stmt->execute([':usuario' => $usuario]);
            $fila = $stmt->fetch();

            if ($fila && password_verify($clave, $fila['contrasena_hash'])) {
                session_regenerate_id(true); // nuevo ID de sesión (evita session fixation)
                $_SESSION['usuario_id'] = (int) $fila['id'];
                $_SESSION['usuario']    = $fila['usuario'];
                header('Location: index.php');
                exit;
            }
            // Mismo mensaje si falla el usuario o la contraseña (no revela cuál)
            $error = 'Usuario o contraseña incorrectos.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Tikray</title>
    <link rel="stylesheet" href="login.css">
</head>

<body>

    <main class="tarjeta">
        <h1 class="logo">TIKRAY</h1>
        <p class="subtitulo" id="subtitulo">Inicia sesión o regístrate</p>

        <form class="formulario" id="formulario" method="post" action="login.php" novalidate>

            <!-- login.js cambia este valor entre "login" y "registro" -->
            <input type="hidden" name="accion" id="accion" value="login">

            <div class="campo">
                <label for="usuario">Usuario:</label>
                <input type="text" id="usuario" name="usuario" value="<?= e($usuario) ?>" required>
            </div>

            <div class="campo oculto" id="campo-correo">
                <label for="correo">Correo:</label>
                <input type="email" id="correo" name="correo" value="<?= e($correo) ?>">
            </div>

            <div class="campo">
                <label for="contrasena">Contraseña:</label>
                <input type="password" id="contrasena" name="contrasena" required>
                <p class="ayuda oculto" id="ayuda">La contraseña debe tener más de 6 caracteres</p>
            </div>

            <?php if ($exito !== ''): ?>
                <p class="mensaje exito"><?= e($exito) ?></p>
            <?php endif; ?>

            <p class="mensaje oculto" id="mensaje"></p>

            <button type="submit" class="boton boton-azul" id="boton-entrar">iniciar sesión</button>
            <button type="button" class="boton boton-borde" id="boton-cambiar">registrarse</button>

        </form>
    </main>

    <footer class="equipo">
        <p>Integrantes del equipo:</p>
        <p>Delgado Trujillo Miguel Angel</p>
        <p>Flores Huerta Christopher Diego</p>
        <p>Guzman Cardenas Angel Zabdiel</p>
        <p>Magdaleno Gonzalez Cristopher Jovanni</p>
        <p>Orduña Barrera Danlli Gerardo</p>
    </footer>

    <script src="login.js"></script>
    <script>
        // PHP le dice a JavaScript en qué modo abrir y qué error mostrar
        <?php if ($modo === 'registro'): ?>
        cambiarModo();
        <?php endif; ?>
        <?php if ($error !== ''): ?>
        mostrarError(<?= json_encode($error, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>);
        <?php endif; ?>
    </script>
</body>
</html>