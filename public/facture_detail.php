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
    die("<div class='alert alert-danger text-center mt-5'>❌ Facture introuvable.</div>");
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
    <title>Détails de la facture - Billify</title>
    <link href="https://cdn.jsdelivr.net/npm/bootswatch@5.3.3/dist/morph/bootstrap.min.css" rel="stylesheet">
    <link href="../public/css/custom.css" rel="stylesheet">
</head>
<body class="bg-light">

    <nav class="navbar navbar-expand-lg bg-primary navbar-dark mb-4">
    <div class="container-fluid">
        <a class="navbar-brand" href="factures.php">Billify</a>
        <div class="navbar-nav">
        <a class="nav-link" href="ajouter_facture.php">Créer une facture</a>
        <a class="nav-link" href="factures.php">Liste des factures</a>
        </div>
    </div>
    </nav>

<div class="container mt-5 mb-5">
    <div class="card shadow-lg">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
            <h3 class="mb-0">Facture n°<?= $facture['id'] ?></h3>
            <a href="factures.php" class="btn btn-light btn-sm fw-bold">⬅ Retour</a>
        </div>

        <div class="card-body">
            <h4 class="text-primary mb-3"><?= htmlspecialchars($facture['client_nom']) ?></h4>
            <p><strong>Date :</strong> <?= htmlspecialchars($facture['date_facture']) ?></p>
            <p><strong>Email :</strong> <?= htmlspecialchars($facture['email']) ?></p>
            <p><strong>Adresse :</strong> <?= htmlspecialchars($facture['adresse']) ?></p>
            <p><strong>SIRET :</strong> <?= htmlspecialchars($facture['siret']) ?></p>

            <hr>

            <h5 class="mt-4 mb-3 text-success">Prestations</h5>
            <table class="table table-hover table-bordered align-middle">
                <thead class="table-primary">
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

            <div class="mt-4 text-end">
                <h5>Total HT : <span class="text-dark"><?= number_format($facture['total_ht'], 2, ',', ' ') ?> €</span></h5>
                <h5>TVA (20%) : <span class="text-dark"><?= number_format($facture['total_tva'], 2, ',', ' ') ?> €</span></h5>
                <h4 class="text-success fw-bold">Total TTC : <?= number_format($facture['total_ttc'], 2, ',', ' ') ?> €</h4>
            </div>
        </div>

        <div class="card-footer d-flex justify-content-end gap-3">
            <a href="export_pdf_dompdf.php?id=<?= $facture['id'] ?>" target="_blank" class="btn btn-outline-primary">
                📄 Télécharger PDF
            </a>
        </div>
    </div>
</div>

</body>
</html>
