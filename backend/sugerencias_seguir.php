<?php
/* backend/sugerencias_seguir.php */
require_once __DIR__ . '/conexion.php';

$miId = requerir_login();

try {
    $pdo = conectar();
    $stmt = $pdo->prepare(
        'SELECT u.id, u.usuario, u.avatar,
                (SELECT COUNT(*) FROM seguidores s2 WHERE s2.seguido_id = u.id) AS seguidores
         FROM usuarios u
         WHERE u.id <> ?
           AND NOT EXISTS (
               SELECT 1 FROM seguidores s WHERE s.seguidor_id = ? AND s.seguido_id = u.id
           )
         ORDER BY seguidores DESC, u.id DESC
         LIMIT 4'
    );
    $stmt->execute([$miId, $miId]);
    $sugerencias = array_map(static function ($row) {
        return [
            'id'         => (int) $row['id'],
            'usuario'    => $row['usuario'],
            'avatar'     => $row['avatar'] ?: 'img/jose_torres.jpg',
            'seguidores' => (int) $row['seguidores'],
        ];
    }, $stmt->fetchAll());

    responder(true, 'Sugerencias cargadas.', ['sugerencias' => $sugerencias]);
} catch (Throwable $e) {
    error_log('Tikray sugerencias_seguir.php: ' . $e->getMessage());
    responder(false, 'Error del servidor. Intenta más tarde.', [], 500);
}