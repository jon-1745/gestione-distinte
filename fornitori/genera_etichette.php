<?php
session_start();
// Controllo di sicurezza per admin e fornitore
if (!isset($_SESSION['fornitore_id']) && !isset($_SESSION['admin_id'])) { 
    http_response_code(403); 
    die('Accesso negato.'); 
}
require_once '../vendor/autoload.php';
require_once '../db_conn.php';
use Dompdf\Dompdf;
use Picqer\Barcode\BarcodeGeneratorPNG;

$id_fornitore_sessione = $_SESSION['fornitore_id'] ?? null;
$is_admin = isset($_SESSION['admin_id']);
$ids = [];
if (isset($_GET['id'])) { 
    $ids[] = (int)$_GET['id']; 
} elseif (isset($_GET['ids'])) { 
    $ids = array_filter(array_map('intval', explode(',', $_GET['ids']))); 
}

if (empty($ids)) { die('Nessun ID specificato.'); }

$placeholders = implode(',', array_fill(0, count($ids), '?'));
$params = $ids;
$sql = "SELECT c.barcode, c.tipo, d.riferimenti, d.data_carico, s.nome_scarico, f.nome AS nome_fornitore, c.id_distinta
        FROM colli AS c
        JOIN distinte AS d ON c.id_distinta = d.id
        JOIN scarichi AS s ON c.id_scarico = s.id
        JOIN fornitori AS f ON c.id_fornitore = f.id
        WHERE c.id_distinta IN ({$placeholders})";
if (!$is_admin) {
    $sql .= " AND c.id_fornitore = ?";
    $params[] = $id_fornitore_sessione;
}
$sql .= " ORDER BY c.id_distinta, c.id";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $colli = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { 
    die("Errore nel recupero dei colli: " . $e->getMessage()); 
}

if (!$colli) { die('Nessun collo trovato o non autorizzato.'); }

$colli_raggruppati = [];
foreach ($colli as $collo) { 
    $colli_raggruppati[$collo['id_distinta']][] = $collo; 
}

$generator = new BarcodeGeneratorPNG();
$html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>
            @page { margin: 0.5cm; }
            body { font-family: Helvetica, sans-serif; }
            .tabella-etichette { width: 100%; border-collapse: separate; border-spacing: 2px; }
            .cella-etichetta {
                width: 50%;
                border: 1px dotted #aaa;
                padding: 4px 6px;
                vertical-align: top;
                page-break-inside: avoid;
                height: 5.4cm; /* Altezza ottimizzata per 5 righe su A4 */
            }
            .cella-etichetta h3 { margin: 0 0 4px 0; font-size: 13px; font-weight: bold; }
            .cella-etichetta p { margin: 1px 0; font-size: 11px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            .collo-info { margin-bottom: 5px !important; } /* Aggiunge spazio dopo la riga "Collo" */
            .barcode { text-align: center; }
            .barcode img { max-width: 100%; height: 30px; }
            .barcode p { font-size: 9px; letter-spacing: 1px; }
         </style></head><body>';
$html .= '<table class="tabella-etichette">';

$contatore_globale = 0;
foreach ($colli_raggruppati as $id_distinta => $colli_della_distinta) {
    $contatore_distinta = 0;
    $totale_della_distinta = count($colli_della_distinta);
    $info_distinta = $colli_della_distinta[0];
    $data_carico_formattata = (new DateTime($info_distinta['data_carico']))->format('d/m/Y');

    foreach($colli_della_distinta as $collo) {
        $contatore_distinta++;
        $contatore_globale++;

        if (($contatore_globale % 2) == 1) { 
            $html .= '<tr>'; 
        }

        $barcode_image = base64_encode($generator->getBarcode($collo['barcode'], $generator::TYPE_CODE_128, 2, 40));
        $html .= '<td class="cella-etichetta">';
        $html .= "<h3>Dest.: " . htmlspecialchars($info_distinta['nome_scarico']) . "</h3>";
        $html .= "<p><strong>Mitt.:</strong> " . htmlspecialchars($info_distinta['nome_fornitore']) . "</p>";
        $html .= "<p><strong>Data Carico:</strong> " . $data_carico_formattata . "</p>";
        $html .= "<p><strong>Rif. DDT:</strong> " . htmlspecialchars($info_distinta['riferimenti']) . "</p>";
        $html .= "<p class='collo-info'><strong>Collo: $contatore_distinta / $totale_della_distinta</strong></p>";
        $html .= '<div class="barcode">';
        $html .= '<img src="data:image/png;base64,' . $barcode_image . '">';
        $html .= "<p>" . htmlspecialchars($collo['barcode']) . "</p>";
        $html .= '</div></td>';

        if (($contatore_globale % 2) == 0) { 
            $html .= '</tr>'; 
        }
    }
}
if (($contatore_globale % 2) != 0) {
    $html .= '<td></td></tr>';
}
$html .= '</table></body></html>';

$nome_file = "Etichette.pdf";
if (count($ids) === 1) {
    $riferimento = preg_replace('/[^a-zA-Z0-9-]/', '_', $colli[0]['riferimenti']);
    $data = (new DateTime($colli[0]['data_carico']))->format('Y-m-d');
    $nome_file = "Etichette_{$riferimento}_{$data}.pdf";
} else {
    $data = (new DateTime($colli[0]['data_carico']))->format('Y-m-d');
    $nome_file = "Etichette_Multiple_{$data}.pdf";
}

$dompdf = new Dompdf(['isHtml5ParserEnabled' => true, 'isRemoteEnabled' => true]);
$dompdf->loadHtml($html);
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$dompdf->stream($nome_file, ["Attachment" => false]);
exit();
?>