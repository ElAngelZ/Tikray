<?php
require 'conexion.php';

header('Content-Type: application/json; charset=utf-8');

function responder(int $codigo, array $datos): void
{
    http_response_code($codigo);
    echo json_encode($datos);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    responder(405, ['ok' => false, 'error' => 'Método no permitido']);
}
if (!usuario_logueado()) {
    responder(401, ['ok' => false, 'error' => 'Debes iniciar sesión']);
}

// JavaScript manda JSON: { post_id: 1, csrf: "..." }
$entrada = json_decode(file_get_contents('php://input'), true);

if (!is_array($entrada) || !csrf_valido($entrada['csrf'] ?? null)) {
    responder(403, ['ok' => false, 'error' => 'Solicitud no válida']);
}

$postId = filter_var($entrada['post_id'] ?? null, FILTER_VALIDATE_INT);
if ($postId === false || $postId < 1) {
    responder(400, ['ok' => false, 'error' => 'post_id inválido']);
}

$uid = $_SESSION['usuario_id'];

try {
    // 1) Intentar quitar el like
    $stmt = $pdo->prepare('DELETE FROM likes WHERE usuario_id = :uid AND post_id = :pid');
    $stmt->execute([':uid' => $uid, ':pid' => $postId]);

    if ($stmt->rowCount() > 0) {
        $liked = false;                 // existía → se quitó
    } else {
        // 2) No existía → lo ponemos (si el post no existe, la llave foránea falla)
        $stmt = $pdo->prepare('INSERT INTO likes (usuario_id, post_id) VALUES (:uid, :pid)');
        $stmt->execute([':uid' => $uid, ':pid' => $postId]);
        $liked = true;
    }

    // 3) Total actualizado
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM likes WHERE post_id = :pid');
    $stmt->execute([':pid' => $postId]);

    responder(200, ['ok' => true, 'liked' => $liked, 'total' => (int) $stmt->fetchColumn()]);

} catch (PDOException $ex) {
    if ($ex->getCode() === '23000') {   // el post no existe (o doble clic simultáneo)
        responder(404, ['ok' => false, 'error' => 'El post no existe']);
    }
    error_log($ex->getMessage());
    responder(500, ['ok' => false, 'error' => 'Error del servidor']);
}