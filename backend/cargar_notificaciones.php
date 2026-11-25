<?php
/* backend/cargar_notificaciones.php */
require_once __DIR__ . '/conexion.php';

$usuarioId = requerir_login();
$filtro = $_GET['filtro'] ?? 'todas';

try {
    $pdo = conectar();

    $sql = "SELECT n.id, n.tipo, n.post_id, n.leida, n.actor_id,
                   u.usuario AS actor_usuario, u.avatar AS actor_avatar,
                   p.texto AS post_texto,
                   TIMESTAMPDIFF(SECOND, n.creado_en, NOW()) AS segundos,
                   DATE_FORMAT(n.creado_en, '%d/%m/%Y') AS fecha
            FROM notificaciones n
            INNER JOIN usuarios u ON u.id = n.actor_id
            LEFT JOIN posts p ON p.id = n.post_id
            WHERE n.usuario_id = ?";
    $params = [$usuarioId];

    if ($filtro === 'menciones') {
        $sql .= " AND n.tipo = 'mencion'";
    }

    $sql .= " ORDER BY n.creado_en DESC, n.id DESC LIMIT 50";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $filas = $stmt->fetchAll();

    // Marca como leídas las mostradas
    $stmtMarcar = $pdo->prepare('UPDATE notificaciones SET leida = 1 WHERE usuario_id = ? AND leida = 0');
    $stmtMarcar->execute([$usuarioId]);

    $notificaciones = array_map(static function ($row) {
        return [
            'id'            => (int) $row['id'],
            'tipo'          => $row['tipo'],
            'post_id'       => $row['post_id'] !== null ? (int) $row['post_id'] : null,
            'leida'         => (bool) $row['leida'],
            'actor_id'      => (int) $row['actor_id'],
            'actor_usuario' => $row['actor_usuario'],
            'actor_avatar'  => $row['actor_avatar'] ?: 'img/jose_torres.jpg',
            'post_texto'    => $row['post_texto'] ?? '',
            'tiempo'        => tiempo_relativo((int) $row['segundos'], $row['fecha']),
        ];
    }, $filas);

    responder(true, 'Notificaciones cargadas.', ['notificaciones' => $notificaciones]);
} catch (Throwable $e) {
    error_log('Tikray cargar_notificaciones.php: ' . $e->getMessage());
    responder(false, 'Error del servidor. Intenta más tarde.', [], 500);
}