<?php

class User {
    // Attributs (correspondent aux colonnes de la table)
    private $id;
    private $nom;
    private $prenom;
    private $email;
    private $motDePasse;
    private $numTel;
    private $photoProfil;
    private $status;
    private $role; // ADMIN / ORGANISATEUR / PARTICIPANT

    // --- Constructeur ---
    public function __construct($id = null, $nom = "", $prenom = "", $email = "", $motDePasse = "", $numTel = "", $photoProfil = "",$status ="ACTIF", $role = "PARTICIPANT") {
        $this->id = $id;
        $this->nom = $nom;
        $this->prenom = $prenom;
        $this->email = $email;
        $this->motDePasse = $motDePasse;
        $this->numTel = $numTel;
        $this->photoProfil = $photoProfil;
        $this->status = $status;
        $this->role = $role; // Par défaut, le rôle est PARTICIPANT
    }

    // --- Getters ---
    public function getId() { return $this->id; }
    public function getNom() { return $this->nom; }
    public function getPrenom() { return $this->prenom; }
    public function getEmail() { return $this->email; }
    public function getMotDePasse() { return $this->motDePasse; }
    public function getNumTel() { return $this->numTel; }
    public function getPhotoProfil() { return $this->photoProfil; }
    public function getStatus() { return $this->status; }
    public function getRole() { return $this->role; }

    // --- Setters ---
    public function setNom($nom) { $this->nom = $nom; }
    public function setPrenom($prenom) { $this->prenom = $prenom; }
    public function setEmail($email) { $this->email = $email; }
    public function setMotDePasse($motDePasse) { 
        // Toujours hacher le mot de passe avant d’enregistrer
        $this->motDePasse = password_hash($motDePasse, PASSWORD_DEFAULT);
    }
    public function setNumTel($numTel) { $this->numTel = $numTel; }
    public function setPhotoProfil($photoProfil) { $this->photoProfil = $photoProfil; }
    public function setStatus($status) { $this->status = $status; }
    public function setRole($role) { 
        // Assurez-vous que le rôle est valide
        $validRoles = ['ADMIN', 'ORGANISATEUR', 'PARTICIPANT'];
        if (in_array($role, $validRoles)) {
            $this->role = $role;
        } else {
            throw new Exception("Rôle invalide");
        }
    }
}
