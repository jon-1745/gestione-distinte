<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    exit('Accesso negato.');
}
require_once '../db_conn.php';

$filtro_data_dal = $_GET['data_dal'] ?? '';
$filtro_data_al = $_GET['data_al'] ?? '';
$filtro_fornitore = $_GET['id_fornitore'] ?? '';
$filtro_scarico = $_GET['id_scarico'] ?? '';

// Query SQL aggiornata per recuperare tutti i campi necessari
$sql = "SELECT 
            d.id AS id_distinta, d.data_carico,
            f.id AS id_fornitore, f.nome AS nome_fornitore, f.indirizzo AS indirizzo_fornitore, f.citta AS citta_fornitore, f.cap AS cap_fornitore, f.provincia AS prov_fornitore, f.giro AS giro_fornitore,
            s.id AS id_scarico, s.nome_scarico, s.indirizzo AS indirizzo_scarico, s.citta AS citta_scarico, s.cap AS cap_scarico, s.provincia AS prov_scarico, s.giro AS giro_scarico,
            d.pallet, d.cartoni, d.buste, d.carrelli, d.rotoli,
            d.riferimenti, d.peso, d.volume, d.targa, d.note
        FROM distinte d
        JOIN fornitori f ON d.id_fornitore = f.id
        JOIN scarichi s ON d.id_scarico = s.id
        WHERE 1=1";

$params = [];
if (!empty($filtro_data_dal)) { $sql .= " AND d.data_carico >= ?"; $params[] = $filtro_data_dal; }
if (!empty($filtro_data_al)) { $sql .= " AND d.data_carico <= ?"; $params[] = $filtro_data_al; }
if (!empty($filtro_fornitore)) { $sql .= " AND d.id_fornitore = ?"; $params[] = $filtro_fornitore; }
if (!empty($filtro_scarico)) { $sql .= " AND d.id_scarico = ?"; $params[] = $filtro_scarico; }
$sql .= " ORDER BY d.id DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $distinte = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Errore nel recupero dati per l'esportazione: " . $e->getMessage());
}

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="export_distinte_' . date('Y-m-d') . '.csv"');
$output = fopen('php://output', 'w');

// Intestazione CSV aggiornata secondo le tue specifiche
fputcsv($output, [
    'ID Distinta', 'Data Carico', 'ID Terzista', 'Nome Terzista', 'Indirizzo Terzista', 'CAP Terzista', 'Citta Terzista', 'Prov Terzista', 'Giro Terzista',
    'ID Scarico', 'Nome Scarico', 'Indirizzo Scarico', 'CAP Scarico', 'Citta Scarico', 'Prov Scarico', 'Giro Scarico',
    'Pallet', 'Cartoni', 'Buste', 'Carrelli', 'Rotoli',
    'Riferimenti (DDT)', 'Peso (Kg)', 'Volume (m3)', 'Targa', 'Note Distinta'
], ';');

// Dati CSV nel nuovo ordine
foreach ($distinte as $distinta) {
    fputcsv($output, [
        $distinta['id_distinta'], $distinta['data_carico'],
        $distinta['id_fornitore'], $distinta['nome_fornitore'], $distinta['indirizzo_fornitore'], $distinta['cap_fornitore'], $distinta['citta_fornitore'], $distinta['prov_fornitore'], $distinta['giro_fornitore'],
        $distinta['id_scarico'], $distinta['nome_scarico'], $distinta['indirizzo_scarico'], $distinta['cap_scarico'], $distinta['citta_scarico'], $distinta['prov_scarico'], $distinta['giro_scarico'],
        $distinta['pallet'], $distinta['cartoni'], $distinta['buste'], $distinta['carrelli'], $distinta['rotoli'],
        $distinta['riferimenti'], $distinta['peso'], $distinta['volume'], $distinta['targa'], $distinta['note']
    ], ';');
}

fclose($output);
exit();
?>