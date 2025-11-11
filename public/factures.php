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

  <div class="container mt-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
      <h1 class="text-primary">💼 Liste des factures</h1>
      <a href="ajouter_facture.php" class="btn btn-success fw-bold">+ Nouvelle facture</a>
    </div>

    <table class="table table-hover table-bordered align-middle">
      <thead class="table-primary">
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
            <td><strong><?= number_format($facture['total_ttc'], 2, ',', ' ') ?></strong></td>
            <td>
              <a href="facture_detail.php?id=<?= $facture['facture_id'] ?>" class="btn btn-outline-primary btn-sm">Voir</a>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

</body>
</html>
