<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;

// Récupérer l'ID de la facture
$facture_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Charger la facture et le client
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

// Récupérer les prestations
$sql2 = "SELECT * FROM prestations WHERE facture_id = ?";
$stmt2 = $pdo->prepare($sql2);
$stmt2->execute([$facture_id]);
$prestations = $stmt2->fetchAll(PDO::FETCH_ASSOC);

// 💅 Styles intégrés pour le PDF
$style = '
    body { font-family: DejaVu Sans, sans-serif; margin: 30px; color: #333; }
    .header { text-align: center; border-bottom: 3px solid #0d6efd; padding-bottom: 10px; margin-bottom: 20px; }
    .header img { width: 80px; margin-bottom: 10px; }
    h1 { color: #0d6efd; margin-bottom: 5px; }
    h3, h4 { color: #009879; }
    table { width: 100%; border-collapse: collapse; margin-top: 20px; }
    th, td { border: 1px solid #ccc; padding: 8px; }
    th { background-color: #0d6efd; color: white; }
    tr:nth-child(even) { background-color: #f8f9fa; }
    .totaux { text-align: right; margin-top: 20px; font-size: 14px; }
    .footer { text-align: center; font-size: 12px; color: #555; margin-top: 30px; border-top: 1px solid #ddd; padding-top: 10px; }
';

// 🔹 Construction du contenu HTML
$html = '
<html lang="fr">
<head>
<meta charset="UTF-8">
<style>' . $style . '</style>
</head>
<body>

<div class="header">
    <img src="../public/logo.png" alt="Logo"><br>
    <h1>Facture n°' . $facture['id'] . '</h1>
    <p>Date : ' . $facture['date_facture'] . '</p>
</div>

<h3>Client</h3>
<p>
    <strong>' . htmlspecialchars($facture['client_nom']) . '</strong><br>
    ' . htmlspecialchars($facture['adresse']) . '<br>
    ' . htmlspecialchars($facture['email']) . '<br>
    SIRET : ' . htmlspecialchars($facture['siret']) . '
</p>

<h3>Prestations</h3>
<table>
    <thead>
        <tr>
            <th>Désignation</th>
            <th>Quantité</th>
            <th>Prix unitaire (€)</th>
            <th>Total (€)</th>
        </tr>
    </thead>
    <tbody>';

foreach ($prestations as $p) {
    $total = $p['quantite'] * $p['prix_unitaire'];
    $html .= '
        <tr>
            <td>' . htmlspecialchars($p['designation']) . '</td>
            <td style="text-align:center;">' . $p['quantite'] . '</td>
            <td style="text-align:right;">' . number_format($p['prix_unitaire'], 2, ',', ' ') . '</td>
            <td style="text-align:right;">' . number_format($total, 2, ',', ' ') . '</td>
        </tr>';
}

$html .= '
    </tbody>
</table>

<div class="totaux">
    <p><strong>Total HT :</strong> ' . number_format($facture['total_ht'], 2, ',', ' ') . ' €</p>
    <p><strong>TVA (20%) :</strong> ' . number_format($facture['total_tva'], 2, ',', ' ') . ' €</p>
    <h3>Total TTC : ' . number_format($facture['total_ttc'], 2, ',', ' ') . ' €</h3>
</div>

<div class="footer">
    Généré par <strong>Billify</strong> — ' . date('d/m/Y H:i') . '
</div>

</body>
</html>';

// 🧾 Génération du PDF
$dompdf = new Dompdf();
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

// 📄 Envoi du PDF au navigateur
$dompdf->stream('Facture-' . $facture['id'] . '.pdf', ['Attachment' => false]);
