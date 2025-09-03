<?php
require_once 'C:/xampp/htdocs/ProjetAziz/Controller/UserC.php';

header('Content-Type: application/json');

if (!isset($_POST['id'])) {
    echo json_encode(['ok' => false, 'error' => 'ID manquant']);
    exit;
}

$id = (int) $_POST['id'];

try {
    $c = new UserC();
    $ok = $c->toggleStatus($id);

    echo json_encode(['ok' => $ok]);
} catch (Throwable $e) {
    echo json_encode(['ok' => false, 'error' => 'Erreur serveur']);
}
