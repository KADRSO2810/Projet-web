<?php
// Controller/ParticipationC.php
require_once 'C:/xampp/htdocs/ProjetAziz/Config.php';
require_once 'C:/xampp/htdocs/ProjetAziz/Model/Participation.php';

class ParticipationC
{
    /**
     * Inscrire un utilisateur à un événement.
     * - $userId: si null, on prend l'utilisateur connecté via $_SESSION['user']['id'].
     * - Empêche le doublon si contrainte UNIQUE présente (ou vérif manuelle).
     * Retourne l'ID de la participation créée.
     */
    public function create(int $evenementId, ?int $userId = null): int
    {
        if ($userId === null) {
            if (session_status() === PHP_SESSION_NONE) session_start();
            if (empty($_SESSION['user']['id'])) {
                throw new Exception('Utilisateur non connecté');
            }
            $userId = (int) $_SESSION['user']['id'];
        }
        if ($evenementId <= 0 || $userId <= 0) {
            throw new Exception('Paramètres invalides');
        }

        $pdo = config::getConnexion();

        // Vérifier l’existence de l’événement (optionnel mais utile)
        $chk = $pdo->prepare("SELECT id FROM evenements WHERE id = :id LIMIT 1");
        $chk->execute([':id' => $evenementId]);
        if (!$chk->fetch()) {
            throw new Exception('Événement introuvable');
        }

        // Vérifier si déjà inscrit (si pas de contrainte UNIQUE)
        $du = $pdo->prepare("SELECT id FROM participation WHERE user_id = :u AND evenement_id = :e LIMIT 1");
        $du->execute([':u' => $userId, ':e' => $evenementId]);
        if ($du->fetch()) {
            throw new Exception('Déjà inscrit à cet événement');
        }

        $sql = "INSERT INTO participation (user_id, evenement_id, date_participation)
                VALUES (:u, :e, NOW())";
        $st = $pdo->prepare($sql);
        $st->execute([':u' => $userId, ':e' => $evenementId]);

        return (int)$pdo->lastInsertId();
    }

    /**
     * Annuler une participation par ID (contrôle d’appartenance).
     * - Seul le participant lui-même ou un ADMIN peut supprimer.
     */
    public function deleteById(int $participationId, ?int $asUserId = null): bool
    {
        if ($participationId <= 0) throw new Exception('ID participation invalide');

        if ($asUserId === null) {
            if (session_status() === PHP_SESSION_NONE) session_start();
            $asUserId = (int)($_SESSION['user']['id'] ?? 0);
            $role     = strtoupper($_SESSION['user']['role'] ?? '');
        } else {
            $role = ''; // si fourni en service interne
        }

        $pdo = config::getConnexion();

        // Récupérer la participation
        $st = $pdo->prepare("SELECT id, user_id FROM participation WHERE id = :id");
        $st->execute([':id' => $participationId]);
        $row = $st->fetch();
        if (!$row) throw new Exception('Participation introuvable');

        // Autorisation : le propriétaire ou un ADMIN
        if ($role !== 'ADMIN' && (int)$row['user_id'] !== $asUserId) {
            throw new Exception('Non autorisé');
        }

        $del = $pdo->prepare("DELETE FROM participation WHERE id = :id");
        return $del->execute([':id' => $participationId]);
    }

    /**
     * Annuler par (evenement_id, user_id) — pratique pour un bouton "Me désinscrire".
     */
    public function deleteByEventAndUser(int $evenementId, ?int $userId = null): bool
    {
        if ($userId === null) {
            if (session_status() === PHP_SESSION_NONE) session_start();
            $userId = (int)($_SESSION['user']['id'] ?? 0);
            if ($userId <= 0) throw new Exception('Utilisateur non connecté');
        }

        $pdo = config::getConnexion();
        $st = $pdo->prepare("DELETE FROM participation WHERE evenement_id = :e AND user_id = :u");
        return $st->execute([':e' => $evenementId, ':u' => $userId]);
    }

    /**
     * Lister les participants d’un événement (avec pagination).
     */
    public function listByEvent(int $evenementId, int $page = 1, int $size = 20): array
    {
        if ($evenementId <= 0) throw new Exception('ID événement invalide');
        $pdo  = config::getConnexion();
        $page = max(1, $page);
        $size = max(1, min(100, $size));
        $off  = ($page - 1) * $size;

        $sqlCount = "SELECT COUNT(*) FROM participation WHERE evenement_id = :e";
        $st = $pdo->prepare($sqlCount);
        $st->execute([':e' => $evenementId]);
        $total = (int)$st->fetchColumn();

        // Jointure simple pour récupérer le nom/prénom/email
        $sql = "SELECT p.id, p.user_id, p.evenement_id, p.date_participation,
                       u.nom, u.prenom, u.email
                FROM participation p
                JOIN users u ON u.id = p.user_id
                WHERE p.evenement_id = :e
                ORDER BY p.date_participation DESC
                LIMIT :lim OFFSET :off";
        $st = $pdo->prepare($sql);
        $st->bindValue(':e', $evenementId, PDO::PARAM_INT);
        $st->bindValue(':lim', $size, PDO::PARAM_INT);
        $st->bindValue(':off', $off, PDO::PARAM_INT);
        $st->execute();
        $items = $st->fetchAll();

        return ['total' => $total, 'page' => $page, 'size' => $size, 'items' => $items];
    }

    /**
     * Lister MES participations (utilisateur connecté).
     */
    public function listMine(int $page = 1, int $size = 20): array
    {
        if (session_status() === PHP_SESSION_NONE) session_start();
        $userId = (int)($_SESSION['user']['id'] ?? 0);
        if ($userId <= 0) throw new Exception('Utilisateur non connecté');

        $pdo  = config::getConnexion();
        $page = max(1, $page);
        $size = max(1, min(100, $size));
        $off  = ($page - 1) * $size;

        $sqlCount = "SELECT COUNT(*) FROM participation WHERE user_id = :u";
        $st = $pdo->prepare($sqlCount);
        $st->execute([':u' => $userId]);
        $total = (int)$st->fetchColumn();

        // On renvoie aussi des infos d’événement
        $sql = "SELECT p.id, p.date_participation,
                       e.id AS evenement_id, e.titre, e.date_debut, e.date_fin, e.lieu, e.image, e.prix, e.statut
                FROM participation p
                JOIN evenements e ON e.id = p.evenement_id
                WHERE p.user_id = :u
                ORDER BY p.date_participation DESC
                LIMIT :lim OFFSET :off";
        $st = $pdo->prepare($sql);
        $st->bindValue(':u', $userId, PDO::PARAM_INT);
        $st->bindValue(':lim', $size, PDO::PARAM_INT);
        $st->bindValue(':off', $off, PDO::PARAM_INT);
        $st->execute();
        $items = $st->fetchAll();

        return ['total' => $total, 'page' => $page, 'size' => $size, 'items' => $items];
    }

    /**
     * Vérifier si l’utilisateur est inscrit à un événement.
     */
    public function isUserParticipating(int $evenementId, ?int $userId = null): bool
    {
        if ($userId === null) {
            if (session_status() === PHP_SESSION_NONE) session_start();
            $userId = (int)($_SESSION['user']['id'] ?? 0);
            if ($userId <= 0) return false;
        }
        $pdo = config::getConnexion();
        $st = $pdo->prepare("SELECT 1 FROM participation WHERE evenement_id = :e AND user_id = :u LIMIT 1");
        $st->execute([':e' => $evenementId, ':u' => $userId]);
        return (bool)$st->fetchColumn();
    }

    /**
     * Compter les participants d’un événement.
     */
    public function countByEvent(int $evenementId): int
    {
        $pdo = config::getConnexion();
        $st = $pdo->prepare("SELECT COUNT(*) FROM participation WHERE evenement_id = :e");
        $st->execute([':e' => $evenementId]);
        return (int)$st->fetchColumn();
    }
}
