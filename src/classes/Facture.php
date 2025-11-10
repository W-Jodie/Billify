<?php
require_once __DIR__ . '/Prestation.php';

class Facture {
    private $id;
    private $client_id;
    private $date_facture;
    private $prestations = []; // tableau d'objets Prestation

    public function __construct($client_id, $date_facture = null) {
        $this->client_id = $client_id;
        $this->date_facture = $date_facture ?? date('Y-m-d');
    }

    public function ajouterPrestation(Prestation $prestation) {
        $this->prestations[] = $prestation;
    }

    public function calculerTotalHT() {
        $total = 0;
        foreach ($this->prestations as $p) {
            $total += $p->getTotalHT();
        }
        return $total;
    }

    public function calculerTVA($taux = 20) {
        return $this->calculerTotalHT() * ($taux / 100);
    }

    public function calculerTTC($taux = 20) {
        return $this->calculerTotalHT() + $this->calculerTVA($taux);
    }

    public function save($pdo) {
        $sql = "INSERT INTO factures (client_id, date_facture, total_ht, total_tva, total_ttc) VALUES (?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            $this->client_id,
            $this->date_facture,
            $this->calculerTotalHT(),
            $this->calculerTVA(),
            $this->calculerTTC()
        ]);
        $this->id = $pdo->lastInsertId();

        // Sauvegarde des prestations associées
        foreach ($this->prestations as $p) {
            $p->setFactureId($this->id);
            $p->save($pdo);
        }
    }
}
