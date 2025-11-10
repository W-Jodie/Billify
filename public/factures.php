<?php
require_once __DIR__ . '/../config/database.php';

// Récupérer la liste des factures et leurs clients associés
$sql = "
    SELECT f.id AS facture_id, f.date_facture, f.total_ttc, c.nom AS client_nom, c.email
    FROM factures f
    JOIN clients c ON f.client_id = c.id
    ORDER BY f.date_facture DESC
";

$stmt = $pdo->query($sql);
$factures = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Liste des factures - Billify</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; padding: 30px; }
        h1 { color: #333; }
        table { width: 100%; border-collapse: collapse; background: white; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        th, td { padding: 12px 15px; text-align: left; border-bottom: 1px solid #ddd; }
        th { background-color: #009879; color: white; }
        tr:hover { background-color: #f1f1f1; }
        a { color: #009879; text-decoration: none; }
        a:hover { text-decoration: underline; }
    </style>
</head>
<body>

<h1>Liste des factures</h1>

<table>
    <thead>
        <tr>
            <th>ID</th>
            <th>Date</th>
            <th>Client</th>
            <th>Email</th>
            <th>Total TTC (€)</th>
            <th>Détails</th>
        </tr>
    </thead>
    <tbody>
        <?php foreach ($factures as $facture): ?>
            <tr>
                <td><?= htmlspecialchars($facture['facture_id']) ?></td>
                <td><?= htmlspecialchars($facture['date_facture']) ?></td>
                <td><?= htmlspecialchars($facture['client_nom']) ?></td>
                <td><?= htmlspecialchars($facture['email']) ?></td>
                <td><?= number_format($facture['total_ttc'], 2, ',', ' ') ?></td>
                <td><a href="facture_detail.php?id=<?= $facture['facture_id'] ?>">Voir</a></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>

</body>
</html>
