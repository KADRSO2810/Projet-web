<?php
// evenement_get.php
header('Content-Type: application/json; charset=utf-8');
require_once 'C:/xampp/htdocs/ProjetAziz/Config.php';
require_once 'C:/xampp/htdocs/ProjetAziz/Controller/EvenementC.php';

try {
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    if ($id <= 0) { echo json_encode(['ok'=>false,'error'=>'ID manquant']); exit; }

    $c = new EvenementC();
    $ev = $c->get($id);
    if (!$ev) { echo json_encode(['ok'=>false,'error'=>'Événement introuvable']); exit; }

    echo json_encode(['ok'=>true, 'item'=>$ev]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false, 'error'=>'Erreur serveur']);
}
