<?php
header('Content-Type: application/json; charset=utf-8');
require_once 'C:/xampp/htdocs/ProjetAziz/Controller/ParticipationC.php';

try {
    // soit id de participation…
    if (isset($_POST['id'])) {
        $id = (int)$_POST['id'];
        $c  = new ParticipationC();
        $ok = $c->deleteById($id);
        echo json_encode(['ok' => $ok]);
        exit;
    }
    // … soit pair (evenement_id, user_id courant)
    $evenementId = (int)($_POST['evenement_id'] ?? 0);
    if ($evenementId <= 0) throw new Exception('Paramètres invalides');

    $c  = new ParticipationC();
    $ok = $c->deleteByEventAndUser($evenementId);
    echo json_encode(['ok' => $ok]);
} catch (Throwable $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
