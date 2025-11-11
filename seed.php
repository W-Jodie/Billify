<?php
// seed.php — exécuter dans le terminal : php seed.php

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config/database.php';

$faker = Faker\Factory::create('fr_FR'); // locale française

$nbClients = 30;
$nbFactures = 50;

echo "🧹 Nettoyage de la base...\n";

// Vider les tables avant d’injecter
$pdo->exec("SET FOREIGN_KEY_CHECKS = 0");
$pdo->exec("TRUNCATE TABLE prestations");
$pdo->exec("TRUNCATE TABLE factures");
$pdo->exec("TRUNCATE TABLE clients");
$pdo->exec("SET FOREIGN_KEY_CHECKS = 1");

echo "✅ Base nettoyée.\n\n";
echo "🚀 Début du seed...\n";

// 1️⃣ Générer des clients
$clientsIds = [];
for ($i = 0; $i < $nbClients; $i++) {
    $nom = $faker->name;
    $adresse = $faker->address;
    $email = $faker->unique()->safeEmail;
    $siret = $faker->numerify('##############'); // 14 chiffres

    $sql = "INSERT INTO clients (nom, adresse, email, siret) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$nom, $adresse, $email, $siret]);
    $clientsIds[] = $pdo->lastInsertId();
}
echo "👥 Clients injectés : " . count($clientsIds) . "\n";

// 2️⃣ Générer des factures et prestations
$designations = [
    'Création site vitrine',
    'Développement e-commerce',
    'Maintenance mensuelle',
    'Audit technique',
    'Optimisation SEO',
    'Mise à jour sécurité',
    'Installation WordPress',
    'Formation client',
    'Déploiement serveur',
    'Refonte graphique',
];

for ($f = 0; $f < $nbFactures; $f++) {
    $client_id = $clientsIds[array_rand($clientsIds)];
    $date = $faker->dateTimeBetween('-120 days', 'now')->format('Y-m-d');

    $nPrest = rand(1, 4);
    $prestations = []; // réinitialisé à chaque facture
    $totalHT = 0;

    for ($p = 0; $p < $nPrest; $p++) {
        $designation = $faker->randomElement($designations);
        $quantite = rand(1, 5);
        $prix = $faker->randomFloat(2, 20, 1000);

        if (empty($designation) || $prix <= 0) continue;

        $prestations[] = compact('designation', 'quantite', 'prix');
        $totalHT += $quantite * $prix;
    }

    // si aucune prestation valide → on saute cette facture
    if (empty($prestations)) {
        echo "⚠️ Facture ignorée (aucune prestation générée)\n";
        continue;
    }

    $tva = round($totalHT * 0.20, 2);
    $ttc = round($totalHT + $tva, 2);

    // insérer la facture
    $sqlF = "INSERT INTO factures (client_id, date_facture, total_ht, total_tva, total_ttc)
             VALUES (?, ?, ?, ?, ?)";
    $stmtF = $pdo->prepare($sqlF);
    $stmtF->execute([$client_id, $date, $totalHT, $tva, $ttc]);
    $facture_id = $pdo->lastInsertId();

    // insérer les prestations
    foreach ($prestations as $pr) {
        $sqlP = "INSERT INTO prestations (facture_id, designation, quantite, prix_unitaire)
                 VALUES (?, ?, ?, ?)";
        $stmtP = $pdo->prepare($sqlP);
        $stmtP->execute([$facture_id, $pr['designation'], $pr['quantite'], $pr['prix']]);
    }

    if (($f + 1) % 10 === 0) {
        echo "🧾 " . ($f + 1) . " factures créées...\n";
    }
}

echo "\n✅ Seed terminé avec succès ! 🎉\n";
