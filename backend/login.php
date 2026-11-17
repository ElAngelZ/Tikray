<?php

//Configurar los encabezados para que devuelva JSON obligatoriamente
header('Content-Type: application/json');

//Iniciar sesión y conectar a la BD
#session_start();
require 'conexion.php';

$accion  = $_POST['accion'] ?? 'login';
$usuario = trim($_POST['usuario'] ?? '');
$correo  = trim($_POST['correo'] ?? '');
$clave   = $_POST['contrasena'] ?? '';

// ---------------- REGISTRO ----------------
if ($accion === 'registro') {
    if ($usuario === '' || $clave === '' || $correo === '') {
        echo json_encode(['success' => false, 'message' => 'Completa todos los campos.']);
        exit;
    } elseif (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $usuario)) {
        echo json_encode(['success' => false, 'message' => 'El usuario debe tener de 3 a 30 caracteres (letras, números o guion bajo).']);
        exit;
    } elseif (!filter_var($correo, FILTER_VALIDATE_EMAIL) || strlen($correo) > 120) {
        echo json_encode(['success' => false, 'message' => 'Escribe un correo válido.']);
        exit;
    } elseif (strlen($clave) <= 6) {
        echo json_encode(['success' => false, 'message' => 'La contraseña debe tener más de 6 caracteres.']);
        exit;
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

            echo json_encode(['success' => true, 'message' => '¡Cuenta creada con éxito! Ahora inicia sesión.']);
            exit;

        }catch (PDOException $ex) {
            if ($ex->getCode() === '23000') { // violación de UNIQUE
                echo json_encode(['success' => false, 'message' => 'Ese usuario o correo ya está registrado.']);
            }else{
                echo json_encode(['success' => false, 'message' => 'Ocurrió un error en el servidor.']);
            }
            exit;
        }
    }

// ---------------- INICIO DE SESIÓN ----------------
}else{
    if ($usuario === '' || $clave === '') {
        echo json_encode(['success' => false, 'message' => 'Completa el usuario y la contraseña.']);
        exit;
    }
    
    $stmt = $pdo->prepare(
        'SELECT id, usuario, contrasena_hash FROM usuarios WHERE usuario = :usuario');
    $stmt->execute([':usuario' => $usuario]);
    $fila = $stmt->fetch();

    if ($fila && password_verify($clave, $fila['contrasena_hash'])) {
        session_regenerate_id(true); // nuevo ID de sesión (evita session fixation)
        $_SESSION['usuario_id'] = (int) $fila['id'];
        $_SESSION['usuario']    = $fila['usuario'];
                
        echo json_encode(['success' => true]);
        exit;
    }
        
    // Mismo mensaje si falla el usuario o la contraseña (no revela cuál)
    echo json_encode(['success' => false, 'message' => 'Usuario o contraseña incorrectos.']);
    exit;
}
?>