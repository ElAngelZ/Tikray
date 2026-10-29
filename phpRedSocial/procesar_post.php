<?php
require 'conexion.php';
requerir_login();

// Solo se acepta por POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

if (!csrf_valido($_POST['csrf'] ?? null)) {
    http_response_code(403);
    exit('Solicitud no válida.');
}

$texto = trim($_POST['texto'] ?? '');
$largo = mb_strlen($texto, 'UTF-8');   // mb_ para contar bien acentos y emojis

if ($largo === 0) {
    $_SESSION['error_post'] = 'Escribe algo antes de publicar.';
} elseif ($largo > 280) {
    $_SESSION['error_post'] = 'El post no puede pasar de 280 caracteres.';
} else {
    $stmt = $pdo->prepare('INSERT INTO posts (usuario_id, texto) VALUES (:uid, :texto)');
    $stmt->execute([
        ':uid'   => $_SESSION['usuario_id'],
        ':texto' => $texto,
    ]);
}

header('Location: index.php');   // patrón POST → redirect (evita duplicar el post al recargar)
exit;