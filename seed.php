<?php
// seed.php — exécuter : php seed.php
require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config/database.php';

$faker = Faker\Factory::create('fr_FR'); // locale française

$nbClients = 30;
$nbFactures = 50;

echo "Début du seed...\n";

// 1) Générer des clients
$clientsIds = [];
for ($i=0; $i<$nbClients; $i++) {
    $nom = $faker->name;
    $adresse = $faker->address;
    $email = $faker->unique()->safeEmail;
    // Générer un SIRET fictif (14 chiffres) — ne pas utiliser pour production
    $siret = $faker->numerify('##############'); // 14 chiffres

    $sql = "INSERT INTO clients (nom, adresse, email, siret) VALUES (?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$nom, $adresse, $email, $siret]);
    $clientsIds[] = $pdo->lastInsertId();
}
echo "Clients injectés : " . count($clientsIds) . "\n";

// 2) Générer des factures et prestations
for ($f=0; $f<$nbFactures; $f++) {
    // choisir un client aléatoire
    $client_id = $clientsIds[array_rand($clientsIds)];
    // date aléatoire ces 120 derniers jours
    $date = $faker->dateTimeBetween('-120 days', 'now')->format('Y-m-d');

    // générer quelques prestations (1 à 4)
    $nPrest = rand(1,4);
    $totalHT = 0;
    $prestations = [];
    for ($p=0; $p<$nPrest; $p++) {
        $designation = $faker->sentence(3);
        $quantite = rand(1,5);
        $prix = $faker->randomFloat(2, 20, 1500); // entre 20 € et 1500 €
        $total = $quantite * $prix;
        $totalHT += $total;
        $prestations[] = compact('designation','quantite','prix');
    }

    $tva = round($totalHT * 0.20, 2);
    $ttc = round($totalHT + $tva, 2);

    // insert facture
    $sqlF = "INSERT INTO factures (client_id, date_facture, total_ht, total_tva, total_ttc) VALUES (?, ?, ?, ?, ?)";
    $stmtF = $pdo->prepare($sqlF);
    $stmtF->execute([$client_id, $date, $totalHT, $tva, $ttc]);
    $facture_id = $pdo->lastInsertId();

    // insert prestations
    foreach ($prestations as $pr) {
        $sqlP = "INSERT INTO prestations (facture_id, designation, quantite, prix_unitaire) VALUES (?, ?, ?, ?)";
        $stmtP = $pdo->prepare($sqlP);
        $stmtP->execute([$facture_id, $pr['designation'], $pr['quantite'], $pr['prix']]);
    }
    if (($f+1) % 10 === 0) echo ($f+1) . " factures créées...\n";
}

echo "Seed terminé. Factures créées: $nbFactures\n";
