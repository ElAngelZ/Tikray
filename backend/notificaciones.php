<?php
// ==========================================================
//  notificaciones.php - Obtener notificaciones del usuario
//  Genera notificaciones a partir de likes y comentarios
// ==========================================================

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
    // Notificaciones por likes en tus posts
    $sqlLikes = "SELECT
        l.creado_en,
        u.usuario AS actor_usuario,
        p.id AS post_id,
        p.texto AS post_texto,
        'like' AS tipo
    FROM likes l
    JOIN usuarios u ON u.id = l.usuario_id
    JOIN posts p ON p.id = l.post_id
    WHERE p.usuario_id = :uid AND l.usuario_id != :uid
    ORDER BY l.creado_en DESC
    LIMIT 50";

    $stmt = $pdo->prepare($sqlLikes);
    $stmt->execute([':uid' => $uid]);
    $likes = $stmt->fetchAll();

    // Notificaciones por comentarios en tus posts
    $sqlComentarios = "SELECT
        c.creado_en,
        u.usuario AS actor_usuario,
        c.texto AS comentario_texto,
        p.id AS post_id,
        p.texto AS post_texto,
        'comentario' AS tipo
    FROM comentarios c
    JOIN usuarios u ON u.id = c.usuario_id
    JOIN posts p ON p.id = c.post_id
    WHERE p.usuario_id = :uid AND c.usuario_id != :uid
    ORDER BY c.creado_en DESC
    LIMIT 50";

    $stmt = $pdo->prepare($sqlComentarios);
    $stmt->execute([':uid' => $uid]);
    $comentarios = $stmt->fetchAll();

    // Combinar y ordenar por fecha
    $todas = array_merge(
        array_map(function($l) {
            return [
                'creado_en' => $l['creado_en'],
                'actor_usuario' => $l['actor_usuario'],
                'texto' => "le dio like a tu post: \"{$l['post_texto']}\"",
                'tipo' => 'like',
                'post_id' => $l['post_id'],
                'avatar' => 'avatar.png'
            ];
        }, $likes),
        array_map(function($c) {
            return [
                'creado_en' => $c['creado_en'],
                'actor_usuario' => $c['actor_usuario'],
                'texto' => "comentó en tu post: \"{$c['comentario_texto']}\"",
                'tipo' => 'comentario',
                'post_id' => $c['post_id'],
                'avatar' => 'avatar.png'
            ];
        }, $comentarios)
    );

    usort($todas, fn($a, $b) => strtotime($b['creado_en']) - strtotime($a['creado_en']));
    $todas = array_slice($todas, 0, 50);

    // Menciones (comentarios donde te mencionan @usuario)
    $menciones = array_filter($comentarios, function($c) use ($uid) {
        return stripos($c['comentario_texto'], '@' . $_SESSION['usuario']) !== false;
    });

    $menciones = array_map(function($c) {
        return [
            'creado_en' => $c['creado_en'],
            'actor_usuario' => $c['actor_usuario'],
            'texto' => "te mencionó en un comentario: \"{$c['comentario_texto']}\"",
            'tipo' => 'mencion',
            'post_id' => $c['post_id'],
            'avatar' => 'avatar.png'
        ];
    }, $menciones);

    usort($menciones, fn($a, $b) => strtotime($b['creado_en']) - strtotime($a['creado_en']));
    $menciones = array_slice($menciones, 0, 50);

    responder(200, ['ok' => true, 'todas' => $todas, 'menciones' => $menciones]);

} catch (PDOException $ex) {
    error_log($ex->getMessage());
    responder(500, ['ok' => false, 'error' => 'Error del servidor']);
}