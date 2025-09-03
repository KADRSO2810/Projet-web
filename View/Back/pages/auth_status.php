<?php
// auth_status.php
session_start();
header('Content-Type: application/json; charset=utf-8');

// Accepte les deux variantes: $_SESSION['user'] et/ou $_SESSION['user_id']
$user = $_SESSION['user'] ?? null;

// Si seul user_id est défini, expose au moins l'id (et des valeurs vides pour le reste)
if (!$user && !empty($_SESSION['user_id'])) {
    $user = ['id' => (int)$_SESSION['user_id']];
}

if ($user) {
    echo json_encode([
        'connected' => true,
        'id'        => isset($user['id']) ? (int)$user['id'] : null,
        'prenom'    => $user['prenom'] ?? '',
        'nom'       => $user['nom'] ?? '',
        'email'     => $user['email'] ?? '',
        'role'      => strtoupper($user['role'] ?? ''),      // "ORGANISATEUR", "PARTICIPANT", ...
        'photo'     => $user['photo_profil'] ?? null
    ]);
} else {
    echo json_encode(['connected' => false]);
}
