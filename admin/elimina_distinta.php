<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login_admin.php');
    exit();
}

require_once '../db_conn.php';
require_once '../utils/csrf_helper.php';

$id_distinta = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_distinta <= 0) {
    die("ID non valido.");
}

// Se il form di conferma è stato inviato, procedi con l'eliminazione
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificaTokenCsrf();
try {
    // Prima recuperiamo i dettagli per il log, POI eliminiamo
    $stmt_info = $pdo->prepare("SELECT riferimenti FROM distinte WHERE id = ?");
    $stmt_info->execute([$id_distinta]);
    $riferimento = $stmt_info->fetchColumn();

    $stmt_delete = $pdo->prepare("DELETE FROM distinte WHERE id = ?");
    $stmt_delete->execute([$id_distinta]);

    // Registra l'evento nel log
    $log_attore = "Admin: " . ($_SESSION['admin_username'] ?? 'sconosciuto');
    $log_azione = "ELIMINAZIONE DISTINTA";
    $log_dettagli = "Eliminata distinta ID #{$id_distinta} (Rif: {$riferimento})";
    $pdo->prepare("INSERT INTO log_attivita (attore, azione, dettagli) VALUES (?, ?, ?)")->execute([$log_attore, $log_azione, $log_dettagli]);

    $_SESSION['success_message'] = "Distinta ID #{$id_distinta} eliminata con successo.";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Errore durante l'eliminazione della distinta.";
    }
    header('Location: visualizza_distinte.php');
    exit();
}

// Altrimenti, recupera i dati completi della distinta per mostrarli nella conferma
try {
    // === QUERY POTENZIATA per avere più dettagli ===
    $sql = "SELECT 
                d.riferimenti, d.data_carico,
                f.nome AS nome_fornitore,
                s.nome_scarico,
                (d.pallet + d.cartoni + d.buste + d.carrelli + d.rotoli) AS quantita_totale
            FROM distinte d
            JOIN fornitori f ON d.id_fornitore = f.id
            JOIN scarichi s ON d.id_scarico = s.id
            WHERE d.id = ?";
            
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_distinta]);
    $distinta = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$distinta) {
        die("Distinta non trovata.");
    }
} catch (PDOException $e) {
    die("Errore nel recupero dei dati della distinta.");
}
$csrf_token = generaTokenCsrf();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conferma Eliminazione</title>
    <link rel="stylesheet" href="../css/_base.css">
    <style>
        body { display: block; }
        .confirmation-container { max-width: 600px; margin: 50px auto; padding: 30px; text-align: center; background-color: #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1); border-radius: 8px; }
        .confirmation-container p { font-size: 18px; line-height: 1.6; }
        .details-box { background-color: #f8f9fa; border: 1px solid #dee2e6; border-radius: 5px; padding: 15px; margin: 20px 0; text-align: left; }
        .btn { padding: 10px 20px; text-decoration: none; color: white; border-radius: 4px; font-weight: bold; margin: 0 10px; border: none; cursor: pointer; font-size: 16px; }
        .btn-danger { background-color: #d9534f; }
        .btn-secondary { background-color: #6c757d; }
    </style>
</head>
<body>
    <div class="confirmation-container">
        <h1>Attenzione!</h1>
        <p>Sei sicuro di voler eliminare definitivamente la seguente distinta?</p>
        
        <div class="details-box">
            <strong>Fornitore:</strong> <?php echo htmlspecialchars($distinta['nome_fornitore']); ?><br>
            <strong>Destinazione:</strong> <?php echo htmlspecialchars($distinta['nome_scarico']); ?><br>
            <strong>Riferimento DDT:</strong> <?php echo htmlspecialchars($distinta['riferimenti']); ?><br>
            <strong>Data Carico:</strong> <?php echo htmlspecialchars((new DateTime($distinta['data_carico']))->format('d/m/Y')); ?><br>
            <strong>Quantità Totale Colli:</strong> <?php echo htmlspecialchars($distinta['quantita_totale']); ?>
        </div>
        
        <form action="elimina_distinta.php?id=<?php echo $id_distinta; ?>" method="POST" style="margin-top: 20px;">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <button type="submit" class="btn btn-danger">Sì, elimina</button>
            <a href="visualizza_distinte.php" class="btn btn-secondary">Annulla</a>
        </form>
    </div>
</body>
</html>