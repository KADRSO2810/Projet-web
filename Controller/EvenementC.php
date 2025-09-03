<?php
// Controller/EvenementC.php
require_once 'C:/xampp/htdocs/ProjetAziz/Config.php';

class EvenementC {

    /* CREATE */
public function create(array $payload): bool {
    // Assurer la session pour lire l'utilisateur connecté
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['user']['id'])) {
        throw new Exception('Utilisateur non authentifié');
    }
    $organisateurId = (int) $_SESSION['user']['id'];

    $pdo = config::getConnexion();

    if (empty($payload['titre']) || empty($payload['date_debut']) || empty($payload['lieu'])) {
        throw new Exception('Champs obligatoires: titre, date_debut, lieu');
    }

    $sql = "INSERT INTO evenements (
                titre, description, date_debut, date_fin, lieu, capacite, statut, prix, image, organisateur_id
            ) VALUES (
                :titre, :description, :date_debut, :date_fin, :lieu, :capacite, :statut, :prix, :image, :organisateur_id
            )";

    $st = $pdo->prepare($sql);
    return $st->execute([
        ':titre'           => trim($payload['titre']),
        ':description'     => $payload['description'] ?? null,
        ':date_debut'      => $payload['date_debut'],            
        ':date_fin'        => $payload['date_fin']   ?? null,
        ':lieu'            => trim($payload['lieu']),
        ':capacite'        => isset($payload['capacite']) ? (int)$payload['capacite'] : null,
        ':statut'          => !empty($payload['statut']) ? strtoupper($payload['statut']) : 'BROUILLON',
        ':prix'            => $payload ['prix'],
        ':image'           => $payload['image'] ?? null,
        ':organisateur_id' => $organisateurId
    ]);
}

   // Dans Controller/EvenementC.php
public function getAllEvents(): array
{
    $pdo = config::getConnexion();

    $sql = "
        SELECT 
            id, titre, description, date_debut, date_fin,
            lieu, capacite,  prix, image, statut
        FROM evenements
        ORDER BY date_debut DESC, id DESC
    ";

    $st = $pdo->prepare($sql);
    $st->execute();

    return $st->fetchAll(PDO::FETCH_ASSOC);
}


    /* READ one */
    public function get(int $id): ?array {
        $pdo = config::getConnexion();
        $st = $pdo->prepare("SELECT id, titre, description, date_debut, date_fin, lieu, prix, capacite, statut, image
                             FROM evenements WHERE id = :id LIMIT 1");
        $st->execute([':id'=>$id]);
        $row = $st->fetch();
        return $row ?: null;
    }

    /* UPDATE (partiel, champs fournis) */
    public function update(array $payload): bool {
        if (empty($payload['id'])) throw new Exception('ID manquant');
        $pdo = config::getConnexion();

        $sets = [];
        $params = [':id' => (int)$payload['id']];
        foreach (['titre','description','date_debut','date_fin','lieu','capacite', 'prix','statut','image'] as $f) {
            if (isset($payload[$f])) {
                $sets[] = "$f = :$f";
                $params[":$f"] = ($f==='statut' ? strtoupper($payload[$f]) : $payload[$f]);
            }
        }
        if (!$sets) throw new Exception('Aucune donnée à mettre à jour');

        $sql = "UPDATE evenements SET ".implode(', ', $sets)." WHERE id = :id";
        $st = $pdo->prepare($sql);
        return $st->execute($params);
    }

    /* DELETE */
    public function delete(int $id): bool {
        $pdo = config::getConnexion();
        $st = $pdo->prepare("DELETE FROM evenements WHERE id = :id");
        return $st->execute([':id'=>$id]);
    }
    public function listMyEvents(string $search = '', ?string $statut = null): array {
    if (session_status() === PHP_SESSION_NONE) session_start();
    if (empty($_SESSION['user']['id'])) {
        throw new Exception('Utilisateur non authentifié');
    }

    $pdo = config::getConnexion();
    $uid = (int) $_SESSION['user']['id'];

    $where = ["organisateur_id = :uid"];
    $params = [':uid' => $uid];

    if ($search !== '') {
        $where[] = "(titre LIKE :q OR description LIKE :q OR lieu LIKE :q OR categorie LIKE :q)";
        $params[':q'] = "%$search%";
    }
    if (!empty($statut)) {
        // attend 'actif' | 'annule' | 'termine' comme dans ta BDD
        $where[] = "statut = :st";
        $params[':st'] = $statut;
    }

    $whereSql = 'WHERE ' . implode(' AND ', $where);
    $sql = "SELECT id, titre, description, date_debut, date_fin, lieu, capacite, image, prix, statut
            FROM evenements
            $whereSql
            ORDER BY date_debut ASC, id DESC";
    $st = $pdo->prepare($sql);
    $st->execute($params);
    return $st->fetchAll();
}

}
