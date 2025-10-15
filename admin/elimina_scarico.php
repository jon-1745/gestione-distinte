<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login_admin.php');
    exit();
}

require_once '../db_conn.php';
require_once '../utils/csrf_helper.php';

$id_scarico = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_scarico <= 0) {
    die("ID destinazione non valido.");
}

// Controlla se ci sono distinte associate
$stmt_check = $pdo->prepare("SELECT COUNT(*) FROM distinte WHERE id_scarico = ?");
$stmt_check->execute([$id_scarico]);
$num_distinte = $stmt_check->fetchColumn();

// Se il form di conferma è stato inviato
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificaTokenCsrf();
    if ($num_distinte > 0) {
        $_SESSION['error_message'] = "Impossibile eliminare la destinazione perché è associata a delle distinte.";
    } else {
        try {
            $pdo->beginTransaction();
            // Elimina anche le associazioni con i fornitori (importante!)
            $pdo->prepare("DELETE FROM fornitori_scarichi WHERE id_scarico = ?")->execute([$id_scarico]);
            // Elimina lo scarico
            $pdo->prepare("DELETE FROM scarichi WHERE id = ?")->execute([$id_scarico]);
            $pdo->commit();
            $_SESSION['success_message'] = "Destinazione eliminata con successo.";
            $log_attore = "Admin: " . ($_SESSION['admin_username'] ?? 'sconosciuto');
            $log_azione = "ELIMINAZIONE SCARICO";
            $log_dettagli = "Eliminata destinazione ID #{$id_scarico}";
            $pdo->prepare("INSERT INTO log_attivita (attore, azione, dettagli) VALUES (?, ?, ?)")->execute([$log_attore, $log_azione, $log_dettagli]);
        } catch (PDOException $e) {
            $pdo->rollBack();
            $_SESSION['error_message'] = "Errore durante l'eliminazione.";
        }
    }
    header('Location: gestione_scarichi.php');
    exit();
}

// Mostra la pagina di conferma
try {
    $stmt = $pdo->prepare("SELECT nome_scarico FROM scarichi WHERE id = ?");
    $stmt->execute([$id_scarico]);
    $scarico = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$scarico) {
        die("Destinazione non trovata.");
    }
} catch (PDOException $e) { die("Errore nel recupero dati."); }
$csrf_token = generaTokenCsrf();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8"><title>Conferma Eliminazione</title><link rel="stylesheet" href="../css/_base.css">
    <style>
        body { display: block; } .confirmation-container { max-width: 600px; margin: 50px auto; padding: 30px; text-align: center; background-color: #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1); border-radius: 8px; }
        .btn { padding: 10px 20px; text-decoration: none; color: white; border-radius: 4px; font-weight: bold; margin: 0 10px; border:none; cursor: pointer; } .btn-danger { background-color: #d9534f; } .btn-secondary { background-color: #6c757d; }
        .alert-warning { color: #856404; background-color: #fff3cd; border-color: #ffeeba; padding: 15px; margin-top: 20px; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="confirmation-container">
        <h1>Attenzione!</h1>
        <p>Sei sicuro di voler eliminare la destinazione "<strong><?php echo htmlspecialchars($scarico['nome_scarico']); ?></strong>"?</p>
        <?php if ($num_distinte > 0): ?>
            <div class="alert-warning"><strong>Impossibile eliminare:</strong> Questa destinazione è usata in <strong><?php echo $num_distinte; ?></strong> distinte.</div>
            <div style="margin-top: 30px;"><a href="gestione_scarichi.php" class="btn btn-secondary">OK, torna alla lista</a></div>
        <?php else: ?>
            <form action="elimina_scarico.php?id=<?php echo $id_scarico; ?>" method="POST" style="margin-top: 30px;">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <button type="submit" class="btn btn-danger">Sì, elimina</button>
                <a href="gestione_scarichi.php" class="btn btn-secondary">Annulla</a>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>