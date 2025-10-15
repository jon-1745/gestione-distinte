<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login_admin.php');
    exit();
}

require_once '../db_conn.php';
require_once '../utils/csrf_helper.php';

$id_fornitore = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_fornitore <= 0) {
    die("ID fornitore non valido.");
}

// Controlliamo se ci sono distinte associate a questo fornitore
$stmt_check = $pdo->prepare("SELECT COUNT(*) FROM distinte WHERE id_fornitore = ?");
$stmt_check->execute([$id_fornitore]);
$num_distinte = $stmt_check->fetchColumn();

// Se il form di conferma è stato inviato
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificaTokenCsrf();
    if ($num_distinte > 0) {
        // Non permettiamo l'eliminazione se ci sono distinte collegate
        $_SESSION['error_message'] = "Impossibile eliminare il fornitore perché ha delle distinte associate. Rimuovi prima le sue distinte.";
    } else {
        try {
            $stmt_delete = $pdo->prepare("DELETE FROM fornitori WHERE id = ?");
            $stmt_delete->execute([$id_fornitore]);
            $_SESSION['success_message'] = "Fornitore eliminato con successo.";
            $log_attore = "Admin: " . ($_SESSION['admin_username'] ?? 'sconosciuto');
            $log_azione = "ELIMINAZIONE TERZISTA";
            $log_dettagli = "Eliminato terzista ID #{$id_fornitore}";
            $pdo->prepare("INSERT INTO log_attivita (attore, azione, dettagli) VALUES (?, ?, ?)")->execute([$log_attore, $log_azione, $log_dettagli]);
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Errore durante l'eliminazione del fornitore.";
        }
    }
    header('Location: gestione_fornitori.php');
    exit();
}

// Altrimenti, mostriamo la pagina di conferma
try {
    $stmt = $pdo->prepare("SELECT nome, username FROM fornitori WHERE id = ?");
    $stmt->execute([$id_fornitore]);
    $fornitore = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$fornitore) {
        die("Fornitore non trovato.");
    }
} catch (PDOException $e) {
    die("Errore nel recupero dei dati del fornitore.");
}
$csrf_token = generaTokenCsrf();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Conferma Eliminazione Fornitore</title>
    <link rel="stylesheet" href="../css/_base.css">
    <style>
        body { display: block; }
        .confirmation-container { max-width: 600px; margin: 50px auto; padding: 30px; text-align: center; background-color: #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1); border-radius: 8px; }
        .confirmation-container p { font-size: 18px; }
        .btn { padding: 10px 20px; text-decoration: none; color: white; border-radius: 4px; font-weight: bold; margin: 0 10px; border:none; cursor: pointer; }
        .btn-danger { background-color: #d9534f; }
        .btn-secondary { background-color: #6c757d; }
        .alert-warning { color: #856404; background-color: #fff3cd; border-color: #ffeeba; padding: 15px; margin-top: 20px; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="confirmation-container">
        <h1>Attenzione!</h1>
        <p>Sei sicuro di voler eliminare il fornitore "<strong><?php echo htmlspecialchars($fornitore['nome']); ?></strong>"?</p>
        <p style="font-size: 14px;">(Username: <?php echo htmlspecialchars($fornitore['username']); ?>)</p>

        <?php if ($num_distinte > 0): ?>
            <div class="alert-warning">
                <strong>Impossibile eliminare:</strong> Questo fornitore ha <strong><?php echo $num_distinte; ?></strong> distinte associate.
                Per poterlo eliminare, è necessario prima cancellare o riassegnare tutte le sue spedizioni.
            </div>
            <div style="margin-top: 30px;">
                <a href="gestione_fornitori.php" class="btn btn-secondary">OK, torna alla lista</a>
            </div>
        <?php else: ?>
            <form action="elimina_fornitore.php?id=<?php echo $id_fornitore; ?>" method="POST" style="margin-top: 30px;">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <button type="submit" class="btn btn-danger">Sì, elimina</button>
                <a href="gestione_fornitori.php" class="btn btn-secondary">Annulla</a>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>