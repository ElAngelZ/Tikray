<?php
/* ==========================================================
   SEGUIR.PHP - Alterna seguir / dejar de seguir a un usuario
   ========================================================== */

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/post_item.php';

$miId = requerir_login();

$rawId = $_POST['usuario_id'] ?? $_POST['seguido_id'] ?? null;
$objetivoId = filter_var($rawId, FILTER_VALIDATE_INT);

if ($objetivoId === false || $objetivoId < 1) {
    responder(false, 'ID de usuario no válido.', [], 400);
}

if ($objetivoId === $miId) {
    responder(false, 'No puedes seguirte a ti mismo.', [], 400);
}

try {
    $pdo = conectar();

    $stmtUsuario = $pdo->prepare('SELECT id FROM usuarios WHERE id = ?');
    $stmtUsuario->execute([$objetivoId]);
    if (!$stmtUsuario->fetch()) {
        responder(false, 'El usuario no existe.', [], 404);
    }

    $pdo->beginTransaction();

    $stmtCheck = $pdo->prepare(
        'SELECT 1 FROM seguidores WHERE seguidor_id = ? AND seguido_id = ?'
    );
    $stmtCheck->execute([$miId, $objetivoId]);
    $yaSigue = (bool) $stmtCheck->fetchColumn();

    if ($yaSigue) {
        $stmtDelete = $pdo->prepare(
            'DELETE FROM seguidores WHERE seguidor_id = ? AND seguido_id = ?'
        );
        $stmtDelete->execute([$miId, $objetivoId]);
        $siguiendo = false;
    } else {
        $stmtInsert = $pdo->prepare(
            'INSERT INTO seguidores (seguidor_id, seguido_id) VALUES (?, ?)'
        );
        $stmtInsert->execute([$miId, $objetivoId]);
        $siguiendo = true;
        crear_notificacion($pdo, $objetivoId, $miId, 'seguir', null);
    }

    $stmtSeguidores = $pdo->prepare(
        'SELECT COUNT(*) FROM seguidores WHERE seguido_id = ?'
    );
    $stmtSeguidores->execute([$objetivoId]);
    $totalSeguidores = (int) $stmtSeguidores->fetchColumn();

    $stmtSeguidos = $pdo->prepare(
        'SELECT COUNT(*) FROM seguidores WHERE seguidor_id = ?'
    );
    $stmtSeguidos->execute([$objetivoId]);
    $totalSeguidos = (int) $stmtSeguidos->fetchColumn();

    $pdo->commit();

    responder(true, $siguiendo ? 'Ahora sigues a este usuario.' : 'Dejaste de seguir a este usuario.', [
        'usuario_id'       => $objetivoId,
        'siguiendo'        => $siguiendo,
        'total_seguidores' => $totalSeguidores,
        'total_seguidos'   => $totalSeguidos,
    ]);
} catch (Throwable $e) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log('Tikray seguir.php: ' . $e->getMessage());
    responder(false, 'Error del servidor. Intenta más tarde.', [], 500);
}