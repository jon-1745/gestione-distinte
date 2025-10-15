<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    http_response_code(403);
    die('Accesso negato.');
}

require_once '../db_conn.php';

$id_distinta = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_distinta <= 0) {
    http_response_code(400);
    die('ID distinta non valido.');
}

try {
    // 1. Recupera il nome del file dal database
    $stmt = $pdo->prepare("SELECT file_allegato FROM distinte WHERE id = ?");
    $stmt->execute([$id_distinta]);
    $nome_file = $stmt->fetchColumn();

    if (!$nome_file) {
        http_response_code(404);
        die('Allegato non trovato per questa distinta.');
    }

    // 2. Costruisci il percorso completo e sicuro del file
    $percorso_file = __DIR__ . '/../uploads/' . $nome_file;

    if (!file_exists($percorso_file)) {
        http_response_code(404);
        die('File non trovato sul server.');
    }

    // 3. Invia gli header corretti al browser per forzare il download
    header('Content-Description: File Transfer');
    header('Content-Type: application/pdf'); // Specifichiamo che è un PDF
    header('Content-Disposition: attachment; filename="' . basename($nome_file) . '"');
    header('Expires: 0');
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Content-Length: ' . filesize($percorso_file));
    
    // 4. Leggi il file e invialo al browser
    readfile($percorso_file);
    exit();

} catch (PDOException $e) {
    http_response_code(500);
    die('Errore del database.');
}
?>