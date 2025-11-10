<?php
class Client {
    private $id;
    private $nom;
    private $adresse;
    private $email;
    private $siret;

    public function __construct($nom, $adresse, $email, $siret) {
        $this->nom = $nom;
        $this->adresse = $adresse;
        $this->email = $email;
        $this->siret = $siret;
    }

    // --- Getters ---
    public function getId() { return $this->id; }
    public function getNom() { return $this->nom; }
    public function getAdresse() { return $this->adresse; }
    public function getEmail() { return $this->email; }
    public function getSiret() { return $this->siret; }

    // --- Setters ---
    public function setNom($nom) { $this->nom = $nom; }
    public function setAdresse($adresse) { $this->adresse = $adresse; }
    public function setEmail($email) { $this->email = $email; }
    public function setSiret($siret) { $this->siret = $siret; }

    // --- Méthode pour insérer le client dans la base ---
    public function save($pdo) {
        $sql = "INSERT INTO clients (nom, adresse, email, siret) VALUES (?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$this->nom, $this->adresse, $this->email, $this->siret]);
        $this->id = $pdo->lastInsertId();
    }
}
