<?php
// ==========================================================
//  seguir.php - Seguir / Dejar de seguir usuario
//  POST JSON: { seguido_id: int, accion: 'seguir'|'dejar', csrf: string }
// ==========================================================

header('Content-Type: application/json; charset=utf-8');

require 'conexion.php';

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

$entrada = json_decode(file_get_contents('php://input'), true);

if (!is_array($entrada) || !csrf_valido($entrada['csrf'] ?? null)) {
    responder(403, ['ok' => false, 'error' => 'Solicitud no válida']);
}

$seguidoId = filter_var($entrada['seguido_id'] ?? null, FILTER_VALIDATE_INT);
$accion = $entrada['accion'] ?? '';

if ($seguidoId === false || $seguidoId < 1) {
    responder(400, ['ok' => false, 'error' => 'usuario_id inválido']);
}
if ($seguidoId === $_SESSION['usuario_id']) {
    responder(400, ['ok' => false, 'error' => 'No puedes seguirte a ti mismo']);
}
if (!in_array($accion, ['seguir', 'dejar'], true)) {
    responder(400, ['ok' => false, 'error' => 'Acción inválida']);
}

$seguidorId = $_SESSION['usuario_id'];

try {
    // Verificar que el usuario a seguir existe
    $stmt = $pdo->prepare('SELECT 1 FROM usuarios WHERE id = :id');
    $stmt->execute([':id' => $seguidoId]);
    if (!$stmt->fetch()) {
        responder(404, ['ok' => false, 'error' => 'Usuario no encontrado']);
    }

    if ($accion === 'seguir') {
        $stmt = $pdo->prepare('INSERT INTO seguidores (seguidor_id, seguido_id) VALUES (:sid, :fid)');
        $stmt->execute([':sid' => $seguidorId, ':fid' => $seguidoId]);
        $siguiendo = true;
    } else {
        $stmt = $pdo->prepare('DELETE FROM seguidores WHERE seguidor_id = :sid AND seguido_id = :fid');
        $stmt->execute([':sid' => $seguidorId, ':fid' => $seguidoId]);
        $siguiendo = false;
    }

    responder(200, ['ok' => true, 'siguiendo' => $siguiendo]);

} catch (PDOException $ex) {
    if ($ex->getCode() === '23000') {
        // Duplicate key o constraint check
        if ($accion === 'seguir') {
            responder(409, ['ok' => false, 'error' => 'Ya sigues a este usuario']);
        }
    }
    error_log($ex->getMessage());
    responder(500, ['ok' => false, 'error' => 'Error del servidor']);
}