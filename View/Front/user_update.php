<?php
// user_update.php
session_start();
header('Content-Type: application/json; charset=utf-8');

require_once 'C:/xampp/htdocs/ProjetAziz/Controller/UserC.php';
require_once 'C:/xampp/htdocs/ProjetAziz/Config.php';

// ✅ Accepte les 2 variantes: $_SESSION['user']['id'] ou $_SESSION['user_id']
$userId = null;
if (!empty($_SESSION['user']['id'])) {
    $userId = (int)$_SESSION['user']['id'];
} elseif (!empty($_SESSION['user_id'])) {
    $userId = (int)$_SESSION['user_id'];
}

if (!$userId) {
    echo json_encode(['ok'=>false, 'error'=>'Non connecté']);
    exit;
}

$nom      = trim($_POST['nom'] ?? '');  
$prenom   = trim($_POST['prenom'] ?? '');
$email    = trim($_POST['email'] ?? '');
$numTel   = trim($_POST['num_tel'] ?? '');
$newPwd   = $_POST['new_password'] ?? '';
$errors   = [];

/* ---- Contrôles de saisie ---- */
if ($nom === '' || !preg_match('/^[\p{L}\s\'-]{2,100}$/u', $nom)) {
    $errors['nom'] = "Nom invalide (lettres/espaces, 2–100 caractères)";
}
if ($prenom === '' || !preg_match('/^[\p{L}\s\'-]{2,100}$/u', $prenom)) {
    $errors['prenom'] = "Prénom invalide (lettres/espaces, 2–100 caractères)";
}
if ($email === '' || !preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/', $email)) {
    $errors['email'] = "Email invalide";
} else {
    try {
        $pdo = config::getConnexion();
        $st = $pdo->prepare("SELECT id FROM users WHERE email = :email AND id <> :id LIMIT 1");
        $st->execute([':email'=>$email, ':id'=>$userId]);
        if ($st->fetch()) $errors['email'] = "Cet email est déjà utilisé par un autre compte.";
    } catch (Throwable $e) { /* log si besoin */ }
}
if ($numTel !== '' && !preg_match('/^[0-9]{8,15}$/', $numTel)) {
    $errors['num_tel'] = "Téléphone invalide (8–15 chiffres)";
}
if ($newPwd !== '' && !preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/', $newPwd)) {
    $errors['new_password'] = "Mot de passe ≥8 avec maj, min, chiffre, symbole";
}

/* ---- Upload image de profil (optionnel) ---- */
$photoPath = null;
if (!empty($_FILES['photo_profil']['tmp_name'])) {
    $dir = __DIR__ . '/uploads';
    if (!is_dir($dir)) mkdir($dir, 0777, true);

    $ext = strtolower(pathinfo($_FILES['photo_profil']['name'], PATHINFO_EXTENSION));
    $allowedExt = ['jpg','jpeg','png','webp'];
    if (!in_array($ext, $allowedExt, true)) {
        $errors['photo_profil'] = "Image invalide : formats autorisés jpg, jpeg, png, webp.";
    } else {
        if (!empty($_FILES['photo_profil']['size']) && $_FILES['photo_profil']['size'] > 5*1024*1024) {
            $errors['photo_profil'] = "Image trop volumineuse (max 5 Mo).";
        }
        if (empty($errors['photo_profil'])) {
            $name = 'pp_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
            $dest = $dir . '/' . $name;
            if (!move_uploaded_file($_FILES['photo_profil']['tmp_name'], $dest)) {
                $errors['photo_profil'] = "Échec de l’upload de l’image.";
            } else {
                $photoPath = 'uploads/' . $name; // chemin relatif BDD
            }
        }
    }
}

if (!empty($errors)) {
    echo json_encode(['ok'=>false, 'errors'=>$errors, 'error'=>'Validation échouée']);
    exit;
}

/* ---- Mise à jour ---- */
try {
    $c = new UserC();
    header('Location:update_profil.html');
    $ok = $c->updateProfile(
        $userId,
        $nom,
        $prenom,
        ($numTel !== '' ? $numTel : null),
        ($email  !== '' ? $email  : null),
        $photoPath,
        ($newPwd !== '' ? $newPwd : null)
    );

    if (!$ok) {
        echo json_encode(['ok'=>false, 'error'=>'Mise à jour non effectuée']);
        exit;
    }

    // 🔁 Sync session pour l’UI
    if (!isset($_SESSION['user'])) $_SESSION['user'] = [];
    $_SESSION['user']['id']      = $userId;
    $_SESSION['user']['nom']     = $nom;
    $_SESSION['user']['prenom']  = $prenom;
    $_SESSION['user']['email']   = $email;
    if ($photoPath) $_SESSION['user']['photo_profil'] = $photoPath;

    echo json_encode(['ok'=>true]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['ok'=>false, 'error'=>'Erreur serveur']);
}
