<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;

// --- Récupération de la facture ---
$facture_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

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

// --- Récupérer les prestations ---
$sql2 = "SELECT * FROM prestations WHERE facture_id = ?";
$stmt2 = $pdo->prepare($sql2);
$stmt2->execute([$facture_id]);
$prestations = $stmt2->fetchAll(PDO::FETCH_ASSOC);

// 🎨 Style inspiré de Bootswatch Morph
$style = '
    @page { margin: 30px; }
    body {
        font-family: "DejaVu Sans", sans-serif;
        color: #2b2b2b;
        background: #f9fafb;
    }
    .card {
        border-radius: 10px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 2px 6px rgba(0,0,0,0.08);
        padding: 25px;
        background: white;
    }
    .header {
        text-align: center;
        border-bottom: 3px solid #3b82f6;
        padding-bottom: 15px;
        margin-bottom: 25px;
    }
    .header img { width: 80px; margin-bottom: 10px; }
    h1 {
        color: #3b82f6;
        font-size: 26px;
        margin: 0;
    }
    .subtitle { color: #64748b; font-size: 13px; margin-top: 5px; }
    h3 { color: #2563eb; margin-top: 25px; margin-bottom: 10px; }
    p { line-height: 1.5; font-size: 13px; }
    table {
        width: 100%;
        border-collapse: collapse;
        margin-top: 10px;
        font-size: 12px;
    }
    th {
        background-color: #3b82f6;
        color: white;
        text-align: left;
        padding: 8px;
        border-top-left-radius: 6px;
        border-top-right-radius: 6px;
    }
    td {
        border: 1px solid #e2e8f0;
        padding: 8px;
    }
    tr:nth-child(even) {
        background-color: #f1f5f9;
    }
    .totaux {
        text-align: right;
        margin-top: 20px;
        font-size: 13px;
        color: #1e293b;
    }
    .totaux h3 {
        color: #111827;
        margin-top: 5px;
    }
    .footer {
        text-align: center;
        font-size: 11px;
        color: #6b7280;
        border-top: 1px solid #e5e7eb;
        margin-top: 30px;
        padding-top: 8px;
    }
';

// --- Construction du contenu HTML ---
$html = '
<html lang="fr">
<head>
<meta charset="UTF-8">
<style>' . $style . '</style>
</head>
<body>

<div class="card">

    <div class="header">
        <img src="../public/logo.png" alt="Logo">
        <h1>Facture n°' . $facture['id'] . '</h1>
        <div class="subtitle">Date : ' . $facture['date_facture'] . '</div>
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
                <th style="width: 10%; text-align:center;">Qté</th>
                <th style="width: 20%; text-align:right;">PU (€)</th>
                <th style="width: 20%; text-align:right;">Total (€)</th>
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

</div>
</body>
</html>';

// --- Génération du PDF ---
$dompdf = new Dompdf();
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();
$dompdf->stream('Facture-' . $facture['id'] . '.pdf', ['Attachment' => false]);
