<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'C:/xampp/htdocs/ProjetAziz/Controller/ParticipationC.php';

try {
    $page = (int)($_GET['page'] ?? 1);
    $size = (int)($_GET['size'] ?? 20);

    $c = new ParticipationC();
    $res = $c->listMine($page, $size);
    echo json_encode(['ok' => true] + $res);
} catch (Throwable $e) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
