<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'C:/xampp/htdocs/ProjetAziz/Controller/ParticipationC.php';

try {
    $evenementId = (int)($_POST['evenement_id'] ?? 0);
    if ($evenementId <= 0) throw new Exception('evenement_id invalide');

    $c  = new ParticipationC();
    $id = $c->create($evenementId); // user_id depuis la session
    echo json_encode(['ok' => true, 'id' => $id]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
