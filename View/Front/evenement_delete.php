<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'C:/xampp/htdocs/ProjetAziz/Controller/EvenementC.php';

$id = (int)($_POST['id'] ?? 0);
if ($id <= 0) { echo json_encode(['ok'=>false,'error'=>'ID invalide']); exit; }

try {
    $c = new EvenementC();
    $ok = $c->delete($id);
    echo json_encode(['ok'=>$ok]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false, 'error'=>$e->getMessage()]);
}
