<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/classes/Client.php';
require_once __DIR__ . '/../src/classes/Prestation.php';
require_once __DIR__ . '/../src/classes/Facture.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // 1️⃣ Créer le client
        $client = new Client(
            $_POST['nom'],
            $_POST['adresse'],
            $_POST['email'],
            $_POST['siret']
        );
        $client->save($pdo);

        // 2️⃣ Créer la facture
        $facture = new Facture($client->getId());

        // 3️⃣ Ajouter les prestations
        foreach ($_POST['designation'] as $index => $designation) {
            if (!empty($designation)) {
                $quantite = (int) $_POST['quantite'][$index];
                $prix = (float) $_POST['prix_unitaire'][$index];
                $prestation = new Prestation($designation, $quantite, $prix);
                $facture->ajouterPrestation($prestation);
            }
        }

        // 4️⃣ Sauvegarder la facture complète
        $facture->save($pdo);
        $message = "<div class='alert alert-success text-center'>✅ Facture créée avec succès pour <strong>" . htmlspecialchars($_POST['nom']) . "</strong></div>";
    } catch (Exception $e) {
        $message = "<div class='alert alert-danger text-center'>❌ Erreur : " . $e->getMessage() . "</div>";
    }
}
    // Récupérer les prestations disponibles
    $sqlPrest = "SELECT * FROM catalogue_prestations";
    $prestations = $pdo->query($sqlPrest)->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Créer une facture - Billify</title>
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
            <h3 class="mb-0">🧾 Créer une nouvelle facture</h3>
            <a href="factures.php" class="btn btn-light btn-sm fw-bold">⬅ Retour</a>
        </div>

        <div class="card-body">
            <?= $message ?>

            <form method="POST">
                <h4 class="text-success mt-3 mb-3">Informations client</h4>

                <div class="row mb-3">
                    <div class="col-md-6">
                        <label class="form-label">Nom</label>
                        <input type="text" name="nom" class="form-control" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Email</label>
                        <input type="email" name="email" class="form-control">
                    </div>
                </div>

                <div class="row mb-3">
                    <div class="col-md-8">
                        <label class="form-label">Adresse</label>
                        <input type="text" name="adresse" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">SIRET</label>
                        <input type="text" name="siret" class="form-control">
                    </div>
                </div>

                <hr>

                <h4 class="text-success mt-4 mb-3">Prestations</h4>
                <table id="prestationsTable" class="table table-striped">
                    <thead>
                        <tr>
                            <th>Prestation</th>
                            <th>Quantité</th>
                            <th>Prix unitaire (€)</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td>
                                <select name="designation[]" class="form-select" onchange="majPrix(this)">
                                    <option value="">-- Choisir une prestation --</option>
                                    <?php foreach ($prestations as $p): ?>
                                        <option value="<?= htmlspecialchars($p['nom']) ?>"
                                                data-prix="<?= $p['prix_defaut'] ?>">
                                            <?= htmlspecialchars($p['nom']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </td>
                            <td><input type="number" name="quantite[]" min="1" value="1" class="form-control" required></td>
                            <td><input type="number" step="0.01" name="prix_unitaire[]" class="form-control" required></td>
                            <td><button type="button" class="btn btn-danger" onclick="supprimerLigne(this)">❌</button></td>
                        </tr>
                    </tbody>
                </table>

                <div class="d-flex justify-content-between mt-3">
                    <button type="button" class="btn btn-outline-success fw-bold" onclick="ajouterLigne()">➕ Ajouter une prestation</button>
                    <button type="submit" class="btn btn-primary fw-bold">💾 Enregistrer la facture</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function ajouterLigne() {
    const tbody = document.querySelector('#prestationsTable tbody');
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td>
            <select name="designation[]" class="form-select" onchange="majPrix(this)">
                <option value="">-- Choisir une prestation --</option>
                <?php foreach ($prestations as $p): ?>
                    <option value="<?= htmlspecialchars($p['nom']) ?>"
                            data-prix="<?= $p['prix_defaut'] ?>">
                        <?= htmlspecialchars($p['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </td>
        <td><input type="number" name="quantite[]" min="1" value="1" class="form-control" required></td>
        <td><input type="number" step="0.01" name="prix_unitaire[]" class="form-control" required></td>
        <td><button type="button" class="btn btn-danger" onclick="supprimerLigne(this)">❌</button></td>
    `;
    tbody.appendChild(tr);
}

function supprimerLigne(button) {
    button.closest('tr').remove();
}

function majPrix(select) {
    const prix = select.options[select.selectedIndex].dataset.prix;
    const inputPrix = select.closest('tr').querySelector('input[name="prix_unitaire[]"]');
    if (prix) {
        inputPrix.value = prix;
    }
}
</script>


</body>
</html>
