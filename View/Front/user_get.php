<?php
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'C:/xampp/htdocs/ProjetAziz/Controller/UserC.php';

try {
    // ✅ Accepter $_SESSION['user']['id'] OU $_SESSION['user_id']
    $userId = null;
    if (!empty($_SESSION['user']['id'])) {
        $userId = (int)$_SESSION['user']['id'];
    } elseif (!empty($_SESSION['user_id'])) {
        $userId = (int)$_SESSION['user_id'];
    }

    if (!$userId) {
        echo json_encode(['ok' => false, 'error' => 'Non connecté']);
        exit;
    }

    $c = new UserC();
    $user = $c->getUserById($userId);

    if (!$user) {
        echo json_encode(['ok' => false, 'error' => 'Utilisateur introuvable']);
        exit;
    }

    echo json_encode([
        'ok'     => true,
        'id'     => (int)$user['id'],
        'nom'    => $user['nom'],
        'prenom' => $user['prenom'],
        'email'  => $user['email'],
        'photo'  => $user['photo_profil'] ?? null,
        'role'   => $user['role'] ?? null
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
