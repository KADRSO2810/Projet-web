<?php
require_once 'C:/xampp/htdocs/ProjetAziz/Model/User.php';
require_once 'C:/xampp/htdocs/ProjetAziz/Controller/UserC.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nom         = trim($_POST['nom'] ?? '');
    $prenom      = trim($_POST['prenom'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $motDePasse  = $_POST['mot_de_passe'] ?? '';
    $numTel      = trim($_POST['num_tel'] ?? '');
    $status      = $_POST['status'] ?? 'inactif';
    $role        = $_POST['role'] ?? 'PARTICIPANT';

    $errors = [];

    // ✅ Nom & prénom : uniquement lettres + espaces
    if ($nom === '' || !preg_match('/^[\p{L}\s-]+$/u', $nom)) {
        $errors[] = "Nom invalide (lettres et espaces uniquement).";
    }
    if ($prenom === '' || !preg_match('/^[\p{L}\s-]+$/u', $prenom)) {
        $errors[] = "Prénom invalide (lettres et espaces uniquement).";
    }

    // ✅ Email
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Adresse email invalide.";
    }

    // ✅ Téléphone (8–15 chiffres)
    if (!preg_match('/^[0-9]{8,15}$/', $numTel)) {
        $errors[] = "Numéro de téléphone invalide (8 à 15 chiffres).";
    }

    // ✅ Mot de passe
    if (strlen($motDePasse) < 8) {
        $errors[] = "Le mot de passe doit contenir au moins 8 caractères.";
    }
    if (!preg_match('/[A-Z]/', $motDePasse)) {
        $errors[] = "Le mot de passe doit contenir au moins une lettre majuscule.";
    }
    if (!preg_match('/[a-z]/', $motDePasse)) {
        $errors[] = "Le mot de passe doit contenir au moins une lettre minuscule.";
    }
    if (!preg_match('/[0-9]/', $motDePasse)) {
        $errors[] = "Le mot de passe doit contenir au moins un chiffre.";
    }
    if (!preg_match('/[\W_]/', $motDePasse)) {
        $errors[] = "Le mot de passe doit contenir au moins un symbole.";
    }

    // ✅ Statut
    if (!in_array(strtolower($status), ['actif','inactif'], true)) {
        $errors[] = "Statut invalide (actif/inactif uniquement).";
    }

    // ✅ Rôle
    if (!in_array(strtoupper($role), ['ADMIN','ORGANISATEUR','PARTICIPANT'], true)) {
        $errors[] = "Rôle invalide.";
    }

    // ✅ Upload image (facultatif)
    $photoProfil = null;
    if (isset($_FILES['photo_profil']) && is_uploaded_file($_FILES['photo_profil']['tmp_name'])) {
        $dir = __DIR__ . '/uploads';
        if (!is_dir($dir)) mkdir($dir, 0777, true);

        $ext = strtolower(pathinfo($_FILES['photo_profil']['name'], PATHINFO_EXTENSION));
        $allowedExt = ['jpg','jpeg','png','webp'];
        if (!in_array($ext, $allowedExt, true)) {
            $errors[] = "Image invalide : formats autorisés jpg, jpeg, png, webp.";
        } else {
            $tmp  = $_FILES['photo_profil']['tmp_name'];
            $info = @getimagesize($tmp);
            if (!$info) {
                $errors[] = "Impossible de lire l’image téléchargée.";
            } else {
                [$w, $h] = $info;
                if ($w < 100 || $h < 100) {
                    $errors[] = "L’image doit avoir au moins 100×100 pixels.";
                }
            }
        }

        if (empty($errors)) {
            $name = 'user_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
            $dest = $dir . '/' . $name;
            if (!move_uploaded_file($tmp, $dest)) {
                $errors[] = "Échec de l’upload de l’image.";
            } else {
                $photoProfil = 'uploads/' . $name;
            }
        }
    }

    // --- Si erreurs, on affiche et stop ---
    if (!empty($errors)) {
        header('Content-Type: text/html; charset=utf-8');
        foreach ($errors as $err) {
            echo "❌ " . htmlspecialchars($err) . "<br>";
        }
        exit;
    }

    // ✅ Construire l'objet User
    $user = new User();
    $user->setNom($nom);
    $user->setPrenom($prenom);
    $user->setEmail($email);
    $user->setMotDePasse($motDePasse); // haché dans ton modèle
    $user->setNumTel($numTel);
    $user->setPhotoProfil($photoProfil);
    $user->setStatus($status);
    $user->setRole($role);

    $controller = new UserC();
    if ($controller->ajouterUser($user)) {
        header("Location: sign-in.html");
        exit();
    } else {
        echo "❌ Échec de l'ajout.";
    }
}
