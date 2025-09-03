<?php
session_start();
require_once 'C:/xampp/htdocs/ProjetAziz/Config.php';
require_once 'C:/xampp/htdocs/ProjetAziz/Controller/EvenementC.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user']['id'])) {
    echo json_encode(['ok' => false, 'error' => 'Vous devez être connecté.']);
    exit;
}

try {
    $c = new EvenementC();
    $items = $c->getAllEvents(); // ta méthode qui filtre sur organisateur_id = user connecté
    echo json_encode(['ok' => true, 'items' => $items]);
} catch (Exception $e) {
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
