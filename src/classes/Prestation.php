<?php
class Prestation {
    private $id;
    private $facture_id;
    private $designation;
    private $quantite;
    private $prix_unitaire;

    public function __construct($designation, $quantite, $prix_unitaire, $facture_id = null) {
        $this->designation = $designation;
        $this->quantite = $quantite;
        $this->prix_unitaire = $prix_unitaire;
        $this->facture_id = $facture_id;
    }

    // --- Getter ---
    public function getFactureId() {
        return $this->facture_id;
    }

    // --- Setter ---
    public function setFactureId($facture_id) {
        $this->facture_id = $facture_id;
    }

    public function getTotalHT() {
        return $this->quantite * $this->prix_unitaire;
    }

    public function save($pdo) {
        $sql = "INSERT INTO prestations (facture_id, designation, quantite, prix_unitaire) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$this->facture_id, $this->designation, $this->quantite, $this->prix_unitaire]);
        $this->id = $pdo->lastInsertId();
    }
}
