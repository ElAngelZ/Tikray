<?php
/* backend/cargar_comentarios.php */
require_once __DIR__ . '/conexion.php';

$usuarioId = requerir_login();
$postId = filter_var($_GET['post_id'] ?? '', FILTER_VALIDATE_INT);
if ($postId === false || $postId < 1) {
    responder(false, 'Post no válido.', [], 400);
}

try {
    $pdo = conectar();
    $stmt = $pdo->prepare(
        "SELECT c.id, c.texto, c.usuario_id, u.usuario AS autor, u.avatar,
                TIMESTAMPDIFF(SECOND, c.creado_en, NOW()) AS segundos,
                DATE_FORMAT(c.creado_en, '%d/%m/%Y') AS fecha
         FROM comentarios c
         INNER JOIN usuarios u ON u.id = c.usuario_id
         WHERE c.post_id = ?
         ORDER BY c.creado_en ASC, c.id ASC"
    );
    $stmt->execute([$postId]);
    $filas = $stmt->fetchAll();

    $comentarios = array_map(static function ($row) {
        return [
            'id'         => (int) $row['id'],
            'texto'      => $row['texto'],
            'usuario_id' => (int) $row['usuario_id'],
            'autor'      => $row['autor'],
            'avatar'     => $row['avatar'] ?: 'img/jose_torres.jpg',
            'tiempo'     => tiempo_relativo((int) $row['segundos'], $row['fecha']),
        ];
    }, $filas);

    responder(true, 'Comentarios cargados.', ['comentarios' => $comentarios]);
} catch (Throwable $e) {
    error_log('Tikray cargar_comentarios.php: ' . $e->getMessage());
    responder(false, 'Error del servidor. Intenta más tarde.', [], 500);
}