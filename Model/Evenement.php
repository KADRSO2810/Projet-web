<?php
class Evenement {
    private $id;
    private $titre;
    private $description;
    private $date_debut;
    private $date_fin;
    private $lieu;
    private $organisateur_id;
    private $capacite;
    private $image;
    private $categorie;
    private $prix;
    private $statut;

    public function __construct($titre, $description, $date_debut, $date_fin, $lieu, $organisateur_id, $capacite, $image, $categorie, $prix, $statut) {
        $this->titre = $titre;
        $this->description = $description;
        $this->date_debut = $date_debut;
        $this->date_fin = $date_fin;
        $this->lieu = $lieu;
        $this->organisateur_id = $organisateur_id;
        $this->capacite = $capacite;
        $this->image = $image;
        $this->categorie = $categorie;
        $this->prix = $prix;
        $this->statut = $statut;
    }

    // --- Getters & Setters ---
    public function getId() { return $this->id; }
    public function getTitre() { return $this->titre; }
    public function setTitre($titre) { $this->titre = $titre; }

    public function getDescription() { return $this->description; }
    public function setDescription($description) { $this->description = $description; }

    public function getDateDebut() { return $this->date_debut; }
    public function setDateDebut($date_debut) { $this->date_debut = $date_debut; }

    public function getDateFin() { return $this->date_fin; }
    public function setDateFin($date_fin) { $this->date_fin = $date_fin; }

    public function getLieu() { return $this->lieu; }
    public function setLieu($lieu) { $this->lieu = $lieu; }

    public function getOrganisateurId() { return $this->organisateur_id; }
    public function setOrganisateurId($organisateur_id) { $this->organisateur_id = $organisateur_id; }

    public function getCapacite() { return $this->capacite; }
    public function setCapacite($capacite) { $this->capacite = $capacite; }

    public function getImage() { return $this->image; }
    public function setImage($image) { $this->image = $image; }

    public function getCategorie() { return $this->categorie; }
    public function setCategorie($categorie) { $this->categorie = $categorie; }

    public function getPrix() { return $this->prix; }
    public function setPrix($prix) { $this->prix = $prix; }

    public function getStatut() { return $this->statut; }
    public function setStatut($statut) { $this->statut = $statut; }
}
?>
