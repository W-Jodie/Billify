<?php
// Connexion à la base
require_once __DIR__ . '/../config/database.php';

// Inclusion des classes
require_once __DIR__ . '/../src/classes/Client.php';
require_once __DIR__ . '/../src/classes/Prestation.php';
require_once __DIR__ . '/../src/classes/Facture.php';

// Création d'un client
$client = new Client("Marie Dupont", "12 rue des Lilas, Paris", "marie.dupont@email.com", "12345678900011");
$client->save($pdo);

// Création de prestations
$p1 = new Prestation("Développement site vitrine", 1, 800);
$p2 = new Prestation("Maintenance mensuelle", 2, 120);

// Création de la facture
$facture = new Facture($client->getId());
$facture->ajouterPrestation($p1);
$facture->ajouterPrestation($p2);
$facture->save($pdo);

echo "✅ Facture enregistrée avec succès pour " . $client->getNom();
