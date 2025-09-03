<?php
// evenement_update.php
header('Content-Type: application/json; charset=utf-8');
require_once 'C:/xampp/htdocs/ProjetAziz/Controller/EvenementC.php';

function respond_json($arr, $http = 200){
    http_response_code($http);
    echo json_encode($arr, JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    // Récupération payload (JSON ou form-urlencoded)
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    $isJson = stripos($contentType, 'application/json') !== false;

    if ($isJson) {
        $payload = json_decode(file_get_contents('php://input'), true) ?? [];
    } else {
        $payload = $_POST;
    }

    // ID obligatoire
    $id = (int)($payload['id'] ?? 0);
    if ($id <= 0) {
        respond_json(['ok'=>false, 'error'=>'ID manquant ou invalide'], 400);
    }

    // ---- Normalisation champs ----
    $titre        = trim($payload['titre']        ?? '');
    $description  = trim($payload['description']  ?? '');
    $date_debut_s = trim($payload['date_debut']   ?? '');
    $date_fin_s   = trim($payload['date_fin']     ?? '');
    $lieu         = trim($payload['lieu']         ?? '');
    $capacite_s   = trim($payload['capacite']     ?? '');
    $categorie    = trim($payload['categorie']    ?? '');
    $prix_s       = trim($payload['prix']         ?? '');
    $statut       = strtolower(trim($payload['statut'] ?? 'actif'));
    // image : pour update via JSON, on attend un chemin déjà dispo (pas d’upload ici)
    $image_path   = isset($payload['image']) ? trim($payload['image']) : null;

    // ---- VALIDATIONS (mêmes règles que create) ----

    // 1) Titre (lettres, espaces, ' et -) 2..150
    if ($titre === '' || !preg_match('/^[\p{L}\s\'-]{2,150}$/u', $titre)) {
        respond_json(['ok'=>false, 'error'=>"Titre invalide : lettres/espaces/apostrophes/tirets uniquement (2–150 caractères)."], 400);
    }

    // 2) Lieu requis
    if ($lieu === '') {
        respond_json(['ok'=>false, 'error'=>"Lieu obligatoire."], 400);
    }

    // 3) Dates (acceptent 'YYYY-MM-DDTHH:MM' ou 'YYYY-MM-DD HH:MM')
    $norm = fn($s)=> str_replace('T',' ',$s);

    if ($date_debut_s === '') {
        respond_json(['ok'=>false, 'error'=>"Date de début obligatoire."], 400);
    }
    $dd = DateTime::createFromFormat('Y-m-d H:i', $norm($date_debut_s))
       ?: DateTime::createFromFormat('Y-m-d H:i:s', $norm($date_debut_s));
    if (!$dd) {
        respond_json(['ok'=>false, 'error'=>"Format de date_debut invalide."], 400);
    }

    // La date_debut ne doit pas être dans le passé (on reste cohérent avec create)
    $today = new DateTime('now');
    $today->setTime((int)$today->format('H'), (int)$today->format('i'), 0);
    if ($dd < $today) {
        respond_json(['ok'=>false, 'error'=>"La date de début ne peut pas être antérieure à aujourd’hui."], 400);
    }

    $df = null;
    if ($date_fin_s !== '') {
        $df = DateTime::createFromFormat('Y-m-d H:i', $norm($date_fin_s))
          ?: DateTime::createFromFormat('Y-m-d H:i:s', $norm($date_fin_s));
        if (!$df) {
            respond_json(['ok'=>false, 'error'=>"Format de date_fin invalide."], 400);
        }
        if ($df < $dd) {
            respond_json(['ok'=>false, 'error'=>"La date de fin ne peut pas être avant la date de début."], 400);
        }
    }

    // 4) Capacité >= 0 (ou null si vide)
    $capacite = null;
    if ($capacite_s !== '') {
        if (!ctype_digit($capacite_s)) {
            respond_json(['ok'=>false, 'error'=>"Capacité doit être un entier ≥ 0."], 400);
        }
        $capacite = (int)$capacite_s;
    }

    // 5) Prix >= 0 (ou null si vide)
    $prix = null;
    if ($prix_s !== '') {
        if (!is_numeric($prix_s) || (float)$prix_s < 0) {
            respond_json(['ok'=>false, 'error'=>"Prix doit être un nombre ≥ 0."], 400);
        }
        $prix = (float)$prix_s;
    }

    // 6) Statut limité
    $allowedStatuts = ['actif','annule','termine'];
    if (!in_array($statut, $allowedStatuts, true)) {
        $statut = 'actif';
    }

    // ---- Reconstruction du payload propre pour le controller ----
    $clean = [
        'id'           => $id,
        'titre'        => $titre,
        'description'  => $description ?: null,
        'date_debut'   => $dd->format('Y-m-d H:i:s'),
        'date_fin'     => $df ? $df->format('Y-m-d H:i:s') : null,
        'lieu'         => $lieu,
        'capacite'     => $capacite,
        'categorie'    => $categorie ?: null,
        'prix'         => $prix,
        'statut'       => $statut,
    ];
    if ($image_path !== null && $image_path !== '') {
        $clean['image'] = $image_path; // chemin déjà validé côté upload si vous l’utilisez
    }

    // Appel controller
    $c  = new EvenementC();
    $ok = $c->update($clean);

    respond_json(['ok'=>$ok]);

} catch (Throwable $e) {
    respond_json(['ok'=>false, 'error'=>$e->getMessage()], 500);
}
