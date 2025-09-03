<?php
// evenement_create.php
session_start();

header('Content-Type: application/json; charset=utf-8');
require_once 'C:/xampp/htdocs/ProjetAziz/Controller/EvenementC.php';

function respond_json($arr, $http = 200) {
    http_response_code($http);
    echo json_encode($arr, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // Déterminer le type d'entrée
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $isJson = stripos($contentType, 'application/json') !== false;

    // Récupération payload
    if ($isJson) {
        $raw = file_get_contents('php://input');
        $payload = json_decode($raw, true) ?? [];
    } else {
        $payload = $_POST;
    }

    // Normalisation et trims
    $titre        = trim($payload['titre']        ?? '');
    $description  = trim($payload['description']  ?? '');
    $date_debut_s = trim($payload['date_debut']   ?? '');
    $date_fin_s   = trim($payload['date_fin']     ?? '');
    $lieu         = trim($payload['lieu']         ?? '');
    $capacite_s   = trim($payload['capacite']     ?? '');
    $categorie    = trim($payload['categorie']    ?? '');
    $prix_s       = trim($payload['prix']         ?? '');
    $statut       = strtolower(trim($payload['statut'] ?? 'actif'));
    $image_path   = $payload['image'] ?? null; // peut être rempli plus bas si upload

    // -------- VALIDATIONS --------

    // 1) Titre : uniquement lettres (accents), espaces, apostrophes et tirets
    //    2..150 caractères
    if ($titre === '' || !preg_match('/^[\p{L}\s\'-]{2,150}$/u', $titre)) {
        $msg = "Titre invalide : lettres/espaces/apostrophes/tirets uniquement (2–150 caractères).";
        if ($isJson) respond_json(['ok'=>false,'error'=>$msg], 400);
        header('Location: ajout_events.html?err='.urlencode($msg)); exit;
    }

    // 2) Lieu requis (exigé dans tes formulaires précédents)
    if ($lieu === '') {
        $msg = "Lieu obligatoire.";
        if ($isJson) respond_json(['ok'=>false,'error'=>$msg], 400);
        header('Location: ajout_events.html?err='.urlencode($msg)); exit;
    }

    // 3) Dates : accepter "YYYY-MM-DDTHH:MM" ou "YYYY-MM-DD HH:MM"
    $norm = fn($s)=> str_replace('T', ' ', $s);
    if ($date_debut_s === '') {
        $msg = "Date de début obligatoire.";
        if ($isJson) respond_json(['ok'=>false,'error'=>$msg], 400);
        header('Location: ajout_events.html?err='.urlencode($msg)); exit;
    }

    $dd = DateTime::createFromFormat('Y-m-d H:i', $norm($date_debut_s))
       ?: DateTime::createFromFormat('Y-m-d H:i:s', $norm($date_debut_s));
    if (!$dd) {
        $msg = "Format de date_debut invalide.";
        if ($isJson) respond_json(['ok'=>false,'error'=>$msg], 400);
        header('Location: ajout_events.html?err='.urlencode($msg)); exit;
    }

    // aujourd'hui min (comparaison à la minute près)
    $today = new DateTime('now');
    $today->setTime((int)$today->format('H'), (int)$today->format('i'), 0);
    if ($dd < $today) {
        $msg = "La date de début ne peut pas être antérieure à aujourd’hui.";
        if ($isJson) respond_json(['ok'=>false,'error'=>$msg], 400);
        header('Location: ajout_events.html?err='.urlencode($msg)); exit;
    }

    $df = null;
    if ($date_fin_s !== '') {
        $df = DateTime::createFromFormat('Y-m-d H:i', $norm($date_fin_s))
          ?: DateTime::createFromFormat('Y-m-d H:i:s', $norm($date_fin_s));
        if (!$df) {
            $msg = "Format de date_fin invalide.";
            if ($isJson) respond_json(['ok'=>false,'error'=>$msg], 400);
            header('Location: ajout_events.html?err='.urlencode($msg)); exit;
        }
        if ($df < $dd) {
            $msg = "La date de fin ne peut pas être avant la date de début.";
            if ($isJson) respond_json(['ok'=>false,'error'=>$msg], 400);
            header('Location: ajout_events.html?err='.urlencode($msg)); exit;
        }
    }

    // 4) Capacite : entier >= 0 (facultatif -> null si vide)
    $capacite = null;
    if ($capacite_s !== '') {
        if (!ctype_digit($capacite_s)) {
            $msg = "Capacité doit être un entier ≥ 0.";
            if ($isJson) respond_json(['ok'=>false,'error'=>$msg], 400);
            header('Location: ajout_events.html?err='.urlencode($msg)); exit;
        }
        $capacite = (int)$capacite_s;
    }

    // 5) Prix : nombre >= 0 (facultatif -> null si vide)
    $prix = null;
    if ($prix_s !== '') {
        if (!is_numeric($prix_s) || (float)$prix_s < 0) {
            $msg = "Prix doit être un nombre ≥ 0.";
            if ($isJson) respond_json(['ok'=>false,'error'=>$msg], 400);
            header('Location: ajout_events.html?err='.urlencode($msg)); exit;
        }
        $prix = (float)$prix_s;
    }

    // 6) Statut : limité
    $allowedStatuts = ['actif','annule','termine'];
    if (!in_array($statut, $allowedStatuts, true)) {
        $statut = 'actif';
    }

    // 7) Upload image (si non JSON et si champ présent)
    if (!$isJson && isset($_FILES['image']) && is_uploaded_file($_FILES['image']['tmp_name'])) {
        $dir = __DIR__ . '/uploads';
        if (!is_dir($dir)) mkdir($dir, 0777, true);

        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowedExt = ['jpg','jpeg','png','webp'];
        if (!in_array($ext, $allowedExt, true)) {
            $msg = "Image invalide : formats autorisés jpg, jpeg, png, webp.";
            header('Location: ajout_events.html?err='.urlencode($msg)); exit;
        }

        $tmp  = $_FILES['image']['tmp_name'];
        // Vérifier dimensions exactes 470x629
        $info = @getimagesize($tmp);
        if (!$info) {
            $msg = "Impossible de lire l’image téléchargée.";
            header('Location: ajout_events.html?err='.urlencode($msg)); exit;
        }
        [$w, $h] = $info;
        if ($w != 470 || $h != 629) {
            $msg = "Dimensions image requises : 470×629 pixels (fourni: {$w}×{$h}).";
            header('Location: ajout_events.html?err='.urlencode($msg)); exit;
        }

        $name = 'ev_' . time() . '_' . mt_rand(1000,9999) . '.' . $ext;
        $dest = $dir . '/' . $name;
        if (!move_uploaded_file($tmp, $dest)) {
            $msg = "Échec de l’upload de l’image.";
            header('Location: ajout_events.html?err='.urlencode($msg)); exit;
        }
        $image_path = 'uploads/' . $name; // chemin relatif pour la BDD
    }

    // organiser_id depuis session si disponible
    if (!empty($_SESSION['user']['id'])) {
        $payload['organisateur_id'] = (int)$_SESSION['user']['id'];
    }

    // Mettre à jour $payload pour le controller
    $payload['titre']        = $titre;
    $payload['description']  = $description ?: null;
    $payload['date_debut']   = $dd->format('Y-m-d H:i:s');
    $payload['date_fin']     = $df ? $df->format('Y-m-d H:i:s') : null;
    $payload['lieu']         = $lieu;
    $payload['capacite']     = $capacite;
    $payload['categorie']    = $categorie ?: null;
    $payload['prix']         = $prix;
    $payload['statut']       = $statut;
    if ($image_path) $payload['image'] = $image_path;

    // Appel controller
    $c  = new EvenementC();
    $ok = $c->create($payload);

    if ($isJson) {
        respond_json(['ok'=>$ok]);
    } else {
        if ($ok) {
            header('Location: ajout_events.html?succ=1'); // succès
        } else {
            header('Location: ajout_events.html?err='.urlencode('Insertion échouée'));
        }
        exit;
    }

} catch (Throwable $e) {
    if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== false) {
        respond_json(['ok'=>false, 'error'=>$e->getMessage()], 500);
    } else {
        header('Location: ajout_events.html?err='.urlencode('Erreur serveur')); exit;
    }
}
