<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../vendor/fpdf/fpdf.php';

// Récupérer l'ID de la facture
$facture_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Récupération de la facture et du client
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

// --- Génération du PDF ---
$pdf = new FPDF();
$pdf->AddPage();

// --- En-tête ---
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 10, utf8_decode('Facture n°' . $facture['id']), 0, 1, 'C');

$pdf->SetFont('Arial', '', 12);
$pdf->Cell(0, 10, utf8_decode('Date : ' . $facture['date_facture']), 0, 1, 'C');

$pdf->Ln(10);

// --- Infos client ---
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 8, utf8_decode('Client : ' . $facture['client_nom']), 0, 1);
$pdf->SetFont('Arial', '', 11);
$pdf->Cell(0, 6, utf8_decode('Adresse : ' . $facture['adresse']), 0, 1);
$pdf->Cell(0, 6, utf8_decode('Email : ' . $facture['email']), 0, 1);
$pdf->Cell(0, 6, utf8_decode('SIRET : ' . $facture['siret']), 0, 1);

$pdf->Ln(10);

// --- Tableau des prestations ---
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(80, 10, 'Désignation', 1);
$pdf->Cell(30, 10, 'Qté', 1);
$pdf->Cell(40, 10, 'PU (€)', 1);
$pdf->Cell(40, 10, 'Total (€)', 1);
$pdf->Ln();

$pdf->SetFont('Arial', '', 11);
foreach ($prestations as $p) {
    $total = $p['quantite'] * $p['prix_unitaire'];
    $pdf->Cell(80, 8, utf8_decode($p['designation']), 1);
    $pdf->Cell(30, 8, $p['quantite'], 1, 0, 'C');
    $pdf->Cell(40, 8, number_format($p['prix_unitaire'], 2, ',', ' '), 1, 0, 'R');
    $pdf->Cell(40, 8, number_format($total, 2, ',', ' '), 1, 0, 'R');
    $pdf->Ln();
}

$pdf->Ln(10);

// --- Totaux ---
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(150, 8, 'Total HT :', 0, 0, 'R');
$pdf->Cell(40, 8, number_format($facture['total_ht'], 2, ',', ' ') . ' €', 0, 1, 'R');

$pdf->Cell(150, 8, 'TVA (20%) :', 0, 0, 'R');
$pdf->Cell(40, 8, number_format($facture['total_tva'], 2, ',', ' ') . ' €', 0, 1, 'R');

$pdf->Cell(150, 8, 'Total TTC :', 0, 0, 'R');
$pdf->Cell(40, 8, number_format($facture['total_ttc'], 2, ',', ' ') . ' €', 0, 1, 'R');

$pdf->Ln(20);

// --- Pied de page ---
$pdf->SetFont('Arial', 'I', 10);
$pdf->Cell(0, 10, utf8_decode('Généré par Billify - ' . date('d/m/Y H:i')), 0, 0, 'C');

// --- Sortie du PDF ---
$pdf->Output('I', 'Facture-' . $facture['id'] . '.pdf');
