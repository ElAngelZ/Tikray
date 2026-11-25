<?php
/* ==========================================================
   SUBIR_AVATAR.PHP - Sube y actualiza la foto de perfil
   ========================================================== */

require_once __DIR__ . '/conexion.php';

$miId = requerir_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(false, 'Método no permitido.', [], 405);
}

if (!isset($_FILES['avatar']) || !is_array($_FILES['avatar'])) {
    responder(false, 'No se recibió ningún archivo.', [], 400);
}

$archivo = $_FILES['avatar'];

if (($archivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    $mensajeError = match ($archivo['error'] ?? UPLOAD_ERR_NO_FILE) {
        UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'La imagen excede el tamaño máximo permitido.',
        UPLOAD_ERR_NO_FILE => 'Selecciona una imagen primero.',
        default => 'No se pudo subir la imagen.',
    };
    responder(false, $mensajeError, [], 400);
}

$maxBytes = 2 * 1024 * 1024; // 2 MB
if ((int) ($archivo['size'] ?? 0) <= 0 || (int) $archivo['size'] > $maxBytes) {
    responder(false, 'La imagen debe pesar máximo 2 MB.', [], 400);
}

$tmpPath = $archivo['tmp_name'] ?? '';
if (!is_string($tmpPath) || $tmpPath === '' || !is_uploaded_file($tmpPath)) {
    responder(false, 'Archivo subido no válido.', [], 400);
}

$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mimeReal = $finfo ? finfo_file($finfo, $tmpPath) : false;
if ($finfo) {
    finfo_close($finfo);
}

$extensionesPermitidas = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
];

if (!is_string($mimeReal) || !isset($extensionesPermitidas[$mimeReal])) {
    responder(false, 'Solo se permiten imágenes JPG, PNG o WEBP.', [], 400);
}

// Verifica que realmente sea una imagen válida
if (@getimagesize($tmpPath) === false) {
    responder(false, 'El archivo no parece ser una imagen válida.', [], 400);
}

$carpetaDestino = dirname(__DIR__) . '/uploads/avatars';
if (!is_dir($carpetaDestino) && !mkdir($carpetaDestino, 0775, true) && !is_dir($carpetaDestino)) {
    error_log('Tikray subir_avatar.php: no se pudo crear uploads/avatars');
    responder(false, 'No se pudo preparar la carpeta de imágenes.', [], 500);
}

$ext = $extensionesPermitidas[$mimeReal];
$nombreUnico = sprintf('avatar_%d_%s.%s', $miId, bin2hex(random_bytes(6)), $ext);
$rutaFisica = $carpetaDestino . '/' . $nombreUnico;
$rutaRelativa = 'uploads/avatars/' . $nombreUnico;

if (!move_uploaded_file($tmpPath, $rutaFisica)) {
    error_log('Tikray subir_avatar.php: error al mover archivo a ' . $rutaFisica);
    responder(false, 'Error al guardar la imagen en el servidor.', [], 500);
}

try {
    $pdo = conectar();

    // Recupera el avatar anterior para limpiarlo si vivía en uploads/avatars/
    $stmtPrev = $pdo->prepare('SELECT avatar FROM usuarios WHERE id = ?');
    $stmtPrev->execute([$miId]);
    $avatarAnterior = $stmtPrev->fetchColumn();

    $stmtUpdate = $pdo->prepare('UPDATE usuarios SET avatar = ? WHERE id = ?');
    $stmtUpdate->execute([$rutaRelativa, $miId]);

    if (is_string($avatarAnterior) && $avatarAnterior !== '' && str_starts_with($avatarAnterior, 'uploads/avatars/')) {
        $rutaAnteriorFisica = dirname(__DIR__) . '/' . $avatarAnterior;
        $realBase = realpath($carpetaDestino);
        $realAnterior = realpath($rutaAnteriorFisica);
        if ($realBase !== false && $realAnterior !== false && str_starts_with($realAnterior, $realBase . DIRECTORY_SEPARATOR) && is_file($realAnterior)) {
            @unlink($realAnterior);
        }
    }

    responder(true, 'Foto de perfil actualizada.', [
        'avatar' => $rutaRelativa,
    ]);
} catch (Throwable $e) {
    if (is_file($rutaFisica)) {
        @unlink($rutaFisica);
    }
    error_log('Tikray subir_avatar.php: ' . $e->getMessage());
    responder(false, 'Error del servidor. Intenta más tarde.', [], 500);
}