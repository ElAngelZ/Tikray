<?php
header('Content-Type: application/json; charset=utf-8');

require 'conexion.php';
requerir_login();

function responder(int $codigo, array $datos): void
{
    http_response_code($codigo);
    echo json_encode($datos);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responder(405, ['ok' => false, 'error' => 'Método no permitido']);
}

$uid = $_SESSION['usuario_id'];

try {
    // Likes en tus posts
    $sqlLikes = "SELECT
        l.creado_en,
        u.id AS actor_id,
        u.usuario AS actor_usuario,
        u.avatar_url AS avatar_url,
        p.id AS post_id,
        p.texto AS post_texto,
        'like' AS tipo,
        'le dio like a tu post' AS tipo_texto
    FROM likes l
    JOIN usuarios u ON u.id = l.usuario_id
    JOIN posts p ON p.id = l.post_id
    WHERE p.usuario_id = :uid AND l.usuario_id != :uid
    ORDER BY l.creado_en DESC
    LIMIT 50";

    $stmt = $pdo->prepare($sqlLikes);
    $stmt->execute([':uid' => $uid]);
    $likes = $stmt->fetchAll();

    // Comentarios en tus posts
    $sqlComentarios = "SELECT
        c.creado_en,
        u.id AS actor_id,
        u.usuario AS actor_usuario,
        u.avatar_url AS avatar_url,
        c.id AS comentario_id,
        c.texto AS comentario_texto,
        p.id AS post_id,
        p.texto AS post_texto,
        'comentario' AS tipo,
        'comentó en tu post' AS tipo_texto
    FROM comentarios c
    JOIN usuarios u ON u.id = c.usuario_id
    JOIN posts p ON p.id = c.post_id
    WHERE p.usuario_id = :uid AND c.usuario_id != :uid
    ORDER BY c.creado_en DESC
    LIMIT 50";

    $stmt = $pdo->prepare($sqlComentarios);
    $stmt->execute([':uid' => $uid]);
    $comentarios = $stmt->fetchAll();

    // Combinar
    $todas = array_merge(
        array_map(function($l) {
            return [
                'id' => 'like_' . $l['post_id'] . '_' . $l['actor_id'] . '_' . strtotime($l['creado_en']),
                'creado_en' => $l['creado_en'],
                'actor_id' => (int) $l['actor_id'],
                'actor_usuario' => $l['actor_usuario'],
                'avatar_url' => $l['avatar_url'] ?? 'img/avatar.png',
                'tipo' => $l['tipo'],
                'tipo_texto' => $l['tipo_texto'],
                'texto' => $l['tipo_texto'] . ': "' . mb_substr($l['post_texto'], 0, 100) . '"',
                'leido' => false
            ];
        }, $likes),
        array_map(function($c) {
            return [
                'id' => 'comment_' . $c['comentario_id'],
                'creado_en' => $c['creado_en'],
                'actor_id' => (int) $c['actor_id'],
                'actor_usuario' => $c['actor_usuario'],
                'avatar_url' => $c['avatar_url'] ?? 'img/avatar.png',
                'tipo' => $c['tipo'],
                'tipo_texto' => $c['tipo_texto'],
                'texto' => $c['tipo_texto'] . ': "' . mb_substr($c['comentario_texto'], 0, 100) . '"',
                'leido' => false
            ];
        }, $comentarios)
    );

    usort($todas, fn($a, $b) => strtotime($b['creado_en']) - strtotime($a['creado_en']));
    $todas = array_slice($todas, 0, 50);

    // Menciones
    $menciones = array_filter($comentarios, function($c) {
        return stripos($c['comentario_texto'], '@' . $_SESSION['usuario']) !== false;
    });

    $menciones = array_map(function($c) {
        return [
            'id' => 'mention_' . $c['comentario_id'],
            'creado_en' => $c['creado_en'],
            'actor_id' => (int) $c['actor_id'],
            'actor_usuario' => $c['actor_usuario'],
            'avatar_url' => $c['avatar_url'] ?? 'img/avatar.png',
            'tipo' => 'mencion',
            'tipo_texto' => 'te mencionó',
            'texto' => 'te mencionó en un comentario: "' . mb_substr($c['comentario_texto'], 0, 100) . '"',
            'leido' => false
        ];
    }, $menciones);

    usort($menciones, fn($a, $b) => strtotime($b['creado_en']) - strtotime($a['creado_en']));
    $menciones = array_slice($menciones, 0, 50);

    responder(200, ['ok' => true, 'todas' => $todas, 'menciones' => $menciones]);

} catch (PDOException $ex) {
    error_log($ex->getMessage());
    responder(500, ['ok' => false, 'error' => 'Error del servidor']);
}