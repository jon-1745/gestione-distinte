<?php
session_start();
if (!isset($_SESSION['fornitore_id']) && !isset($_SESSION['admin_id'])) {
    http_response_code(403);
    die('Accesso negato.');
}

require_once '../vendor/autoload.php';
require_once '../db_conn.php';
use Dompdf\Dompdf;
use Dompdf\Options;

$id_fornitore_sessione = $_SESSION['fornitore_id'] ?? null;
$is_admin = isset($_SESSION['admin_id']);
$ids = [];
if (isset($_GET['id'])) {
    $ids[] = (int)$_GET['id'];
} elseif (isset($_GET['ids'])) {
    $ids = array_filter(array_map('intval', explode(',', $_GET['ids'])));
}

if (empty($ids)) {
    die('Nessun ID specificato.');
}

$placeholders = implode(',', array_fill(0, count($ids), '?'));
$params = $ids;

$sql = "SELECT d.*, f.nome AS nome_fornitore, f.indirizzo AS indirizzo_fornitore, f.citta AS citta_fornitore, f.cap AS cap_fornitore, f.provincia AS prov_fornitore, s.nome_scarico, s.indirizzo AS indirizzo_scarico, s.citta AS citta_scarico, s.cap AS cap_scarico, s.provincia AS prov_scarico, s.giro
        FROM distinte AS d
        JOIN fornitori AS f ON d.id_fornitore = f.id
        JOIN scarichi AS s ON d.id_scarico = s.id
        WHERE d.id IN ({$placeholders})";

if (!$is_admin) {
    $sql .= " AND d.id_fornitore = ?";
    $params[] = $id_fornitore_sessione;
}

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $dati_distinte = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Errore nel recupero dei dati: " . $e->getMessage());
}

if (!$dati_distinte) {
    die('Nessuna distinta trovata o non autorizzata.');
}

$html_completo = '';
foreach ($dati_distinte as $dati_distinta) {
    $data_invio_formattata = (new DateTime($dati_distinta['data_invio']))->format('d/m/Y');
    $data_carico_formattata = (new DateTime($dati_distinta['data_carico']))->format('d/m/Y');
    
    $html_completo .= <<<HTML
    <div class="container">
        <div class="header"><h1>BORDERÒ DI SPEDIZIONE</h1><p>Distinta N. {$dati_distinta['id']} del {$data_invio_formattata}</p></div>
        <div class="clearfix">
            <div class="col-50" style="padding-right: 10px;"><div class="section"><div class="section-title">MITTENTE (CARICO)</div><table class="details-table"><tr><td><strong>Rag. Sociale:</strong></td><td>{$dati_distinta['nome_fornitore']}</td></tr><tr><td><strong>Indirizzo:</strong></td><td>{$dati_distinta['indirizzo_fornitore']}</td></tr><tr><td><strong>Città:</strong></td><td>{$dati_distinta['cap_fornitore']} - {$dati_distinta['citta_fornitore']} ({$dati_distinta['prov_fornitore']})</td></tr></table></div></div>
            <div class="col-50"><div class="section"><div class="section-title">DESTINATARIO (SCARICO)</div><table class="details-table"><tr><td><strong>Rag. Sociale:</strong></td><td>{$dati_distinta['nome_scarico']}</td></tr><tr><td><strong>Indirizzo:</strong></td><td>{$dati_distinta['indirizzo_scarico']}</td></tr><tr><td><strong>Città:</strong></td><td>{$dati_distinta['cap_scarico']} - {$dati_distinta['citta_scarico']} ({$dati_distinta['prov_scarico']})</td></tr></table></div></div>
        </div>
        <div class="section"><div class="section-title">DETTAGLI SPEDIZIONE</div><table class="details-table"><tr><td><strong>Data Carico:</strong> {$data_carico_formattata}</td><td><strong>Riferimento DDT:</strong> {$dati_distinta['riferimenti']}</td><td><strong>Targa:</strong> {$dati_distinta['targa']}</td><td><strong>Giro:</strong> {$dati_distinta['giro']}</td></tr></table></div>
        <div class="section"><div class="section-title">RIEPILOGO MERCE</div><table class="summary-table"><thead><tr><th>Pallet</th><th>Cartoni</th><th>Buste</th><th>Carrelli</th><th>Rotoli</th><th>Volume (m³)</th><th>Peso (Kg)</th></tr></thead><tbody><tr><td>{$dati_distinta['pallet']}</td><td>{$dati_distinta['cartoni']}</td><td>{$dati_distinta['buste']}</td><td>{$dati_distinta['carrelli']}</td><td>{$dati_distinta['rotoli']}</td><td>{$dati_distinta['volume']}</td><td><strong>{$dati_distinta['peso']}</strong></td></tr></tbody></table></div>
        <div class="footer"><p>Documento generato automaticamente dal sistema di gestione distinte.</p></div>
    </div>
HTML;

    if ($dati_distinta !== end($dati_distinte)) {
        $html_completo .= '<div style="page-break-after: always;"></div>';
    }
}

$full_html_document = "<!DOCTYPE html><html><head><meta charset=\"UTF-8\"><style>body{font-family:'Helvetica',sans-serif;font-size:12px;color:#333;}.container{width:100%;margin:0 auto;}.header{text-align:center;margin-bottom:20px;}.header h1{margin:0;}.section{border:1px solid #000;padding:10px;margin-bottom:15px;}.section-title{font-size:14px;font-weight:bold;margin-bottom:10px;background-color:#f2f2f2;padding:5px;}.details-table{width:100%;border-collapse:collapse;}.details-table td{padding:4px 0;}.col-50{width:50%;float:left;}.clearfix::after{content:'';clear:both;display:table;}.summary-table{width:100%;margin-top:20px;border-collapse:collapse;}.summary-table th,.summary-table td{border:1px solid #000;padding:8px;text-align:center;}.summary-table th{background-color:#f2f2f2;}.footer{margin-top:40px;text-align:center;font-size:10px;}</style></head><body>{$html_completo}</body></html>";

$nome_file = "Borderò.pdf";
if (count($dati_distinte) === 1) {
    $riferimento = preg_replace('/[^a-zA-Z0-9-]/', '_', $dati_distinte[0]['riferimenti']);
    $data = (new DateTime($dati_distinte[0]['data_carico']))->format('Y-m-d');
    $nome_file = "Bordero_{$riferimento}_{$data}.pdf";
} else {
    $data = (new DateTime($dati_distinte[0]['data_carico']))->format('Y-m-d');
    $nome_file = "Borderò_Multipli_{$data}.pdf";
}

$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('defaultFont', 'Helvetica');
$dompdf = new Dompdf($options);
$dompdf->loadHtml($full_html_document);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$dompdf->stream($nome_file, ["Attachment" => false]);
exit();
?>