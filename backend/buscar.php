<?php
header('Content-Type: application/json; charset=utf-8');

require 'conexion.php';

function responder(int $codigo, array $datos): void
{
    http_response_code($codigo);
    echo json_encode($datos);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    responder(405, ['ok' => false, 'error' => 'Método no permitido']);
}

$q = trim($_GET['q'] ?? '');
$tipo = $_GET['tipo'] ?? 'posts';
$yo = $_SESSION['usuario_id'] ?? 0;

if ($q === '' || mb_strlen($q) < 2) {
    responder(200, ['ok' => true, 'posts' => [], 'usuarios' => []]);
}

$termino = "%{$q}%";

try {
    $resultados = ['posts' => [], 'usuarios' => []];

    // Buscar posts
    if ($tipo === 'posts' || $tipo === 'todos') {
        $sql = "SELECT p.id, p.texto, p.creado_en,
                       u.id AS autor_id, u.usuario AS autor, u.avatar_url,
                       (SELECT COUNT(*) FROM likes l WHERE l.post_id = p.id) AS total_likes,
                       (SELECT COUNT(*) FROM comentarios c WHERE c.post_id = p.id) AS total_comentarios,
                       EXISTS (SELECT 1 FROM likes l2 WHERE l2.post_id = p.id AND l2.usuario_id = :yo) AS yo_di_like
                FROM posts p
                JOIN usuarios u ON u.id = p.usuario_id
                WHERE p.texto LIKE :q
                ORDER BY p.creado_en DESC
                LIMIT 30";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':q' => $termino, ':yo' => $yo]);
        $resultados['posts'] = $stmt->fetchAll();
    }

    // Buscar usuarios
    if ($tipo === 'usuarios' || $tipo === 'todos') {
        $sql = "SELECT u.id, u.usuario, u.avatar_url,
                       (SELECT COUNT(*) FROM posts WHERE usuario_id = u.id) AS total_posts,
                       (SELECT COUNT(*) FROM seguidores WHERE seguido_id = u.id) AS seguidores_count,
                       EXISTS (SELECT 1 FROM seguidores WHERE seguidor_id = :yo AND seguido_id = u.id) AS ya_sigo
                FROM usuarios u
                WHERE u.usuario LIKE :q
                ORDER BY seguidores_count DESC
                LIMIT 20";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':q' => $termino, ':yo' => $yo]);
        $resultados['usuarios'] = $stmt->fetchAll();
    }

    responder(200, ['ok' => true] + $resultados);

} catch (PDOException $ex) {
    error_log($ex->getMessage());
    responder(500, ['ok' => false, 'error' => 'Error del servidor']);
}