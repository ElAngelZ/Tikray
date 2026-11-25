<?php
/* backend/tendencias.php */
require_once __DIR__ . '/conexion.php';

requerir_login();

try {
    $pdo = conectar();
    $stmt = $pdo->query('SELECT texto FROM posts ORDER BY creado_en DESC LIMIT 200');
    $conteo = [];

    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $texto) {
        if (preg_match_all('/#([a-zA-Z0-9_áéíóúÁÉÍÓÚñÑ]{2,40})/u', $texto, $matches)) {
            foreach ($matches[1] as $tag) {
                $etiqueta = '#' . mb_strtolower($tag);
                $conteo[$etiqueta] = ($conteo[$etiqueta] ?? 0) + 1;
            }
        }
    }

    arsort($conteo);
    $tendencias = [];
    foreach (array_slice($conteo, 0, 5, true) as $tag => $total) {
        $tendencias[] = [
            'categoria' => 'Tendencia en Tikray',
            'titulo'    => $tag,
            'total'     => $total . ($total === 1 ? ' post' : ' posts'),
            'consulta'  => $tag,
        ];
    }

    // Respaldo si aún no hay hashtags en posts
    if (empty($tendencias)) {
        $tendencias = [
            ['categoria' => 'Comunidad · Tendencia', 'titulo' => '#chikilin', 'total' => 'Tendencia activa', 'consulta' => '#chikilin'],
            ['categoria' => 'General · Tendencia', 'titulo' => '#tikray', 'total' => 'Nuevo en la red', 'consulta' => '#tikray'],
        ];
    }

    responder(true, 'Tendencias cargadas.', ['tendencias' => $tendencias]);
} catch (Throwable $e) {
    error_log('Tikray tendencias.php: ' . $e->getMessage());
    responder(false, 'Error del servidor. Intenta más tarde.', [], 500);
}