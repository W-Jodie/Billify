<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/classes/Client.php';
require_once __DIR__ . '/../src/classes/Prestation.php';
require_once __DIR__ . '/../src/classes/Facture.php';

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // --- 1. Créer le client ---
        $client = new Client(
            $_POST['nom'],
            $_POST['adresse'],
            $_POST['email'],
            $_POST['siret']
        );
        $client->save($pdo);

        // --- 2. Créer la facture ---
        $facture = new Facture($client->getId());

        // --- 3. Ajouter les prestations ---
        foreach ($_POST['designation'] as $index => $designation) {
            if (!empty($designation)) {
                $quantite = (int) $_POST['quantite'][$index];
                $prix = (float) $_POST['prix_unitaire'][$index];

                $prestation = new Prestation($designation, $quantite, $prix);
                $facture->ajouterPrestation($prestation);
            }
        }

        // --- 4. Sauvegarder la facture complète ---
        $facture->save($pdo);
        $message = "✅ Facture créée avec succès pour " . htmlspecialchars($_POST['nom']);
    } catch (Exception $e) {
        $message = "❌ Erreur : " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Créer une facture - Billify</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f9f9f9; padding: 30px; }
        h1 { color: #333; }
        form { background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        label { display: block; margin-top: 10px; font-weight: bold; }
        input[type=text], input[type=email], input[type=number] {
            width: 100%; padding: 8px; margin-top: 5px; border: 1px solid #ccc; border-radius: 4px;
        }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 8px; border: 1px solid #ddd; text-align: left; }
        th { background-color: #009879; color: white; }
        button { background-color: #009879; color: white; border: none; padding: 10px 15px; margin-top: 15px; border-radius: 5px; cursor: pointer; }
        button:hover { background-color: #007f63; }
        .message { margin-bottom: 20px; font-weight: bold; }
    </style>
</head>
<body>

<h1>Créer une nouvelle facture</h1>

<?php if ($message): ?>
    <div class="message"><?= $message ?></div>
<?php endif; ?>

<form method="POST">

    <h2>Informations client</h2>
    <label>Nom :</label>
    <input type="text" name="nom" required>

    <label>Adresse :</label>
    <input type="text" name="adresse">

    <label>Email :</label>
    <input type="email" name="email">

    <label>SIRET :</label>
    <input type="text" name="siret">

    <h2>Prestations</h2>
    <table id="prestationsTable">
        <thead>
            <tr>
                <th>Désignation</th>
                <th>Quantité</th>
                <th>Prix unitaire (€)</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><input type="text" name="designation[]" required></td>
                <td><input type="number" name="quantite[]" min="1" value="1" required></td>
                <td><input type="number" step="0.01" name="prix_unitaire[]" required></td>
                <td><button type="button" onclick="supprimerLigne(this)">❌</button></td>
            </tr>
        </tbody>
    </table>

    <button type="button" onclick="ajouterLigne()">➕ Ajouter une prestation</button><br>
    <button type="submit">💾 Enregistrer la facture</button>
</form>

<script>
function ajouterLigne() {
    const tbody = document.querySelector('#prestationsTable tbody');
    const tr = document.createElement('tr');
    tr.innerHTML = `
        <td><input type="text" name="designation[]" required></td>
        <td><input type="number" name="quantite[]" min="1" value="1" required></td>
        <td><input type="number" step="0.01" name="prix_unitaire[]" required></td>
        <td><button type="button" onclick="supprimerLigne(this)">❌</button></td>
    `;
    tbody.appendChild(tr);
}

function supprimerLigne(button) {
    button.closest('tr').remove();
}
</script>

<br>
<a href="factures.php">⬅ Retour à la liste des factures</a>

</body>
</html>
