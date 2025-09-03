<?php
require_once 'C:/xampp/htdocs/ProjetAziz/Controller/UserC.php';

header('Content-Type: application/json; charset=utf-8');

$q    = isset($_GET['q']) ? trim($_GET['q']) : '';
$page = (int)($_GET['page'] ?? 1);
$size = (int)($_GET['size'] ?? 10);

try {
    $c = new UserC();
    $res = $c->listUsers($q, $page, $size);

    echo json_encode([
        'ok'    => true,
        'page'  => max(1, $page),
        'size'  => max(1, min(100, $size)),
        'total' => $res['total'],
        'items' => $res['items']
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Erreur serveur']);
}

