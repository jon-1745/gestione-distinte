<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    exit('Accesso negato.');
}
require_once '../db_conn.php';

// Logica per recuperare i filtri dall'URL (invariata)
$filtro_data_dal = $_GET['data_dal'] ?? '';
$filtro_data_al = $_GET['data_al'] ?? '';
$filtro_fornitore = $_GET['id_fornitore'] ?? '';
$filtro_scarico = $_GET['id_scarico'] ?? '';

// Query per trovare gli ID delle distinte che corrispondono ai filtri
$sql_distinte_ids = "SELECT d.id FROM distinte d WHERE 1=1";
$params_distinte_ids = [];
if (!empty($filtro_data_dal)) { $sql_distinte_ids .= " AND d.data_carico >= ?"; $params_distinte_ids[] = $filtro_data_dal; }
if (!empty($filtro_data_al)) { $sql_distinte_ids .= " AND d.data_carico <= ?"; $params_distinte_ids[] = $filtro_data_al; }
if (!empty($filtro_fornitore)) { $sql_distinte_ids .= " AND d.id_fornitore = ?"; $params_distinte_ids[] = $filtro_fornitore; }
if (!empty($filtro_scarico)) { $sql_distinte_ids .= " AND d.id_scarico = ?"; $params_distinte_ids[] = $filtro_scarico; }

$stmt_ids = $pdo->prepare($sql_distinte_ids);
$stmt_ids->execute($params_distinte_ids);
$distinte_ids = $stmt_ids->fetchAll(PDO::FETCH_COLUMN);

$colli = [];
if (!empty($distinte_ids)) {
    $placeholders = implode(',', array_fill(0, count($distinte_ids), '?'));
    
    // Query principale aggiornata per includere f.giro
    $sql_colli = "SELECT 
                    c.id as id_collo, c.barcode, c.tipo,
                    d.id as id_distinta, d.data_carico, d.riferimenti, d.peso, d.volume, d.targa, d.note,
                    f.id AS id_fornitore, f.nome AS nome_fornitore, f.indirizzo AS indirizzo_fornitore, f.citta AS citta_fornitore, f.cap AS cap_fornitore, f.provincia AS prov_fornitore, f.giro AS giro_fornitore,
                    s.id AS id_scarico, s.nome_scarico, s.giro AS giro_scarico, s.indirizzo AS indirizzo_scarico, s.citta AS citta_scarico, s.cap AS cap_scarico, s.provincia AS prov_scarico
                FROM colli c
                JOIN distinte d ON c.id_distinta = d.id
                JOIN fornitori f ON c.id_fornitore = f.id
                JOIN scarichi s ON c.id_scarico = s.id
                WHERE c.id_distinta IN ($placeholders)
                ORDER BY c.id_distinta, c.id ASC";
    
    $stmt_colli = $pdo->prepare($sql_colli);
    $stmt_colli->execute($distinte_ids);
    $colli = $stmt_colli->fetchAll(PDO::FETCH_ASSOC);
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="export_colli_dettaglio_' . date('Y-m-d') . '.csv"');
$output = fopen('php://output', 'w');

// Intestazione CSV aggiornata secondo le tue specifiche
fputcsv($output, [
    'Data Carico', 'ID Terzista', 'Nome Terzista', 'Indirizzo Terzista', 'CAP Terzista', 'Citta Terzista', 'Prov Terzista', 'Giro Terzista',
    'ID Scarico', 'Nome Scarico', 'Indirizzo Scarico', 'CAP Scarico', 'Citta Scarico', 'Prov Scarico', 'Giro Scarico',
    'Barcode', 'Tipo Collo', 'ID Distinta', 'Riferimento DDT', 'Peso Totale Distinta', 'Volume Totale Distinta', 'Targa', 'Note Distinta'
], ';');

// Dati CSV nel nuovo ordine
foreach ($colli as $collo) {
    fputcsv($output, [
        $collo['data_carico'],
        $collo['id_fornitore'], $collo['nome_fornitore'], $collo['indirizzo_fornitore'], $collo['cap_fornitore'], $collo['citta_fornitore'], $collo['prov_fornitore'], $collo['giro_fornitore'],
        $collo['id_scarico'], $collo['nome_scarico'], $collo['indirizzo_scarico'], $collo['cap_scarico'], $collo['citta_scarico'], $collo['prov_scarico'], $collo['giro_scarico'],
        '="' . $collo['barcode'] . '"', // Manteniamo il trucco per Excel
        $collo['tipo'],
        $collo['id_distinta'],
        $collo['riferimenti'],
        $collo['peso'],
        $collo['volume'],
        $collo['targa'],
        $collo['note']
    ], ';');
}

fclose($output);
exit();
?>