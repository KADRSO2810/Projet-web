<?php
require_once 'C:/xampp/htdocs/ProjetAziz/Model/User.php';
require_once 'C:/xampp/htdocs/ProjetAziz/Config.php';

class UserC {
     /**
     * Liste paginée + recherche
     * @param string $search recherche (nom/prenom/email/num_tel)
     * @param int $page numéro de page (>=1)
     * @param int $size taille de page
     * @return array ['total'=>int, 'items'=>array]
     */ 

    // --- Ajouter un utilisateur ---
    public function ajouterUser(User $user) {
        try {
            $db = config::getConnexion(); 

            $sql = "INSERT INTO users (nom, prenom, email, mot_de_passe, num_tel, photo_profil, role) 
                    VALUES (:nom, :prenom, :email, :mot_de_passe, :num_tel, :photo_profil, :role)";
            
            $stmt = $db->prepare($sql);

            $stmt->execute([
                ':nom'          => $user->getNom(),
                ':prenom'       => $user->getPrenom(),
                ':email'        => $user->getEmail(),
                ':mot_de_passe' => $user->getMotDePasse(), // déjà hashé dans ton modèle
                ':num_tel'      => $user->getNumTel(),
                ':photo_profil' => $user->getPhotoProfil(),
                ':role'         => $user->getRole(),
                
            ]);

            return true;
        } catch (Exception $e) {
            echo "❌ Erreur lors de l'ajout: " . $e->getMessage();
            return false;
        }
    }
    
    public function listUsers(string $search = '', int $page = 1, int $size = 10): array {
        $pdo = config::getConnexion();

        $page = max(1, $page);
        $size = max(1, min(100, $size));
        $off  = ($page - 1) * $size;

        $where  = '';
        $params = [];

        if ($search !== '') {
            $where = "WHERE nom LIKE :q OR prenom LIKE :q OR email LIKE :q OR num_tel LIKE :q";
            $params[':q'] = "%$search%";
        }

        // total
        $sqlCount = "SELECT COUNT(*) FROM users $where";
        $stmt = $pdo->prepare($sqlCount);
        $stmt->execute($params);
        $total = (int)$stmt->fetchColumn();

        // page data
        $sql = "SELECT id, nom, prenom, email, num_tel, status, role
                FROM users
                $where
                ORDER BY id DESC
                LIMIT :lim OFFSET :off";
        $stmt = $pdo->prepare($sql);

        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, PDO::PARAM_STR);
        }
        $stmt->bindValue(':lim', $size, PDO::PARAM_INT);
        $stmt->bindValue(':off', $off, PDO::PARAM_INT);

        $stmt->execute();
        $items = $stmt->fetchAll();

        return ['total' => $total, 'items' => $items];
    }
    public function loginUser(string $email, string $password): string
{
    // Vérification des champs vides
    if ($email === '' || $password === '') {
        throw new Exception('⚠️ Veuillez remplir tous les champs obligatoires.');
    }

    $pdo = config::getConnexion();

    $sql = "SELECT id, nom, prenom, email, mot_de_passe, status, role
            FROM users
            WHERE email = :email
            LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    // Vérification utilisateur existant
    if (!$user) {
        throw new Exception('❌ Aucun compte trouvé avec cet email.');
    }

    // Vérification mot de passe
    if (!password_verify($password, $user['mot_de_passe'])) {
        throw new Exception('🔑 Mot de passe incorrect.');
    }

    // Vérification statut
    if (strtoupper($user['status']) !== 'ACTIF') {
        throw new Exception('🚫 Votre compte est inactif. Veuillez contacter l’administrateur.');
    }

    // Créer/mettre à jour la session
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION['user'] = [
        'id'     => $user['id'],
        'nom'    => $user['nom'],
        'prenom' => $user['prenom'],
        'email'  => $user['email'],
        'role'   => $user['role'] ?? 'PARTICIPANT'
    ];

    // Règle métier demandée :
   $role = strtoupper($_SESSION['user']['role']); 

if ($role === 'ADMIN') {
    return 'dashboard.html';
} elseif (in_array($role, ['ORGANISATEUR', 'PARTICIPANT'])) {
    return '/ProjetAziz/View/Front/index.html';
} else {
    // au cas où un rôle inconnu est rencontré
    return 'error.html';
}
}
public function toggleStatus(int $id): bool
{
    $pdo = config::getConnexion();

    // Récupérer le statut actuel
    $sql = "SELECT status FROM users WHERE id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':id' => $id]);
    $user = $stmt->fetch();

    if (!$user) {
        return false;
    }

    $newStatus = ($user['status'] === 'ACTIF') ? 'INACTIF' : 'ACTIF';

    $update = $pdo->prepare("UPDATE users SET status = :st WHERE id = :id");
    return $update->execute([':st' => $newStatus, ':id' => $id]);
}
public function getUserById(int $id): ?array {
        $pdo = config::getConnexion();
        $sql = "SELECT id, nom, prenom, email, num_tel, photo_profil, status, role
                FROM users WHERE id = :id LIMIT 1";
        $st = $pdo->prepare($sql);
        $st->execute([':id' => $id]);
        $u = $st->fetch();
        return $u ?: null;
    }

    /**
     * Met à jour le profil (nom, prenom, num_tel, photo_profil, email optionnel).
     * Si $newPassword non vide => on met à jour le mot de passe (haché).
     * @return bool
     */
    public function updateProfile(int $id, string $nom, string $prenom, ?string $numTel, ?string $email, ?string $photoPath, ?string $newPassword): bool {
        $pdo = config::getConnexion();

        $sets = ["nom = :nom", "prenom = :prenom", "num_tel = :num_tel"];
        $params = [
            ':id'     => $id,
            ':nom'    => $nom,
            ':prenom' => $prenom,
            ':num_tel'=> $numTel
        ];

        if (!empty($email)) {
            $sets[] = "email = :email";
            $params[':email'] = $email;
        }

        if (!empty($photoPath)) {
            $sets[] = "photo_profil = :photo";
            $params[':photo'] = $photoPath;
        }

        if (!empty($newPassword)) {
            $sets[] = "mot_de_passe = :pwd";
            $params[':pwd'] = password_hash($newPassword, PASSWORD_DEFAULT);
        }

        $sql = "UPDATE users SET " . implode(", ", $sets) . " WHERE id = :id";
        $st = $pdo->prepare($sql);
        return $st->execute($params);
    }
}
