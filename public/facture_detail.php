<?php
require_once __DIR__ . '/../config/database.php';

// Récupérer l'ID passé dans l'URL
$facture_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Récupérer la facture et son client
$sql = "
    SELECT f.*, c.nom AS client_nom, c.adresse, c.email, c.siret
    FROM factures f
    JOIN clients c ON f.client_id = c.id
    WHERE f.id = ?
";
$stmt = $pdo->prepare($sql);
$stmt->execute([$facture_id]);
$facture = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$facture) {
    die("❌ Facture introuvable.");
}

// Récupérer les prestations de cette facture
$sql2 = "SELECT * FROM prestations WHERE facture_id = ?";
$stmt2 = $pdo->prepare($sql2);
$stmt2->execute([$facture_id]);
$prestations = $stmt2->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Détails de la facture</title>
    <style>
        body { font-family: Arial, sans-serif; background: #fafafa; padding: 30px; }
        h1, h2 { color: #333; }
        table { width: 100%; border-collapse: collapse; background: white; margin-top: 20px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        th, td { padding: 10px; border-bottom: 1px solid #ccc; text-align: left; }
        th { background: #009879; color: white; }
        a { color: #009879; text-decoration: none; }
    </style>
</head>
<body>

<h1>Facture n°<?= $facture['id'] ?> - <?= htmlspecialchars($facture['client_nom']) ?></h1>
<p><strong>Date :</strong> <?= $facture['date_facture'] ?></p>
<p><strong>Email :</strong> <?= $facture['email'] ?></p>
<p><strong>Adresse :</strong> <?= $facture['adresse'] ?></p>
<p><strong>SIRET :</strong> <?= $facture['siret'] ?></p>

<h2>Prestations</h2>
<table>
    <thead>
        <tr>
            <th>Désignation</th>
            <th>Quantité</th>
            <th>Prix unitaire (€)</th>
            <th>Total (€)</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($prestations as $p): ?>
            <tr>
                <td><?= htmlspecialchars($p['designation']) ?></td>
                <td><?= htmlspecialchars($p['quantite']) ?></td>
                <td><?= number_format($p['prix_unitaire'], 2, ',', ' ') ?></td>
                <td><?= number_format($p['quantite'] * $p['prix_unitaire'], 2, ',', ' ') ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<h3>Total HT : <?= number_format($facture['total_ht'], 2, ',', ' ') ?> €</h3>
<h3>TVA (20%) : <?= number_format($facture['total_tva'], 2, ',', ' ') ?> €</h3>
<h2>Total TTC : <?= number_format($facture['total_ttc'], 2, ',', ' ') ?> €</h2>

<br>
<br><br>
<a href="export_pdf.php?id=<?= $facture['id'] ?>" target="_blank">📄 Télécharger la facture en PDF</a>
<br><br>
<a href="factures.php">⬅ Retour à la liste des factures</a>

</body>
</html>
