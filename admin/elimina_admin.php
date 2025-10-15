<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login_admin.php');
    exit();
}

require_once '../db_conn.php';
require_once '../utils/csrf_helper.php';

$id_admin = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_admin <= 0 || $id_admin == $_SESSION['admin_id']) {
    // Impedisce di auto-eliminarsi o di usare un ID non valido
    header('Location: gestione_admin.php');
    exit();
}

// Controlla quanti admin ci sono in totale
$num_admins = $pdo->query("SELECT COUNT(*) FROM admin")->fetchColumn();

// Se il form di conferma è stato inviato
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificaTokenCsrf();
    if ($num_admins <= 1) {
        $_SESSION['error_message'] = "Impossibile eliminare l'ultimo utente admin rimasto.";
    } else {
        try {
            $stmt_delete = $pdo->prepare("DELETE FROM admin WHERE id = ?");
            $stmt_delete->execute([$id_admin]);
            $_SESSION['success_message'] = "Utente admin eliminato con successo.";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Errore durante l'eliminazione dell'utente.";
        }
    }
    header('Location: gestione_admin.php');
    exit();
}

// Mostra la pagina di conferma
$stmt = $pdo->prepare("SELECT nome, username FROM admin WHERE id = ?");
$stmt->execute([$id_admin]);
$admin = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$admin) { die("Utente admin non trovato."); }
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
        <p>Sei sicuro di voler eliminare l'utente "<strong><?php echo htmlspecialchars($admin['nome']); ?></strong>"?</p>
        <p style="font-size: 14px;">(Username: <?php echo htmlspecialchars($admin['username']); ?>)</p>

        <?php if ($num_admins <= 1): ?>
            <div class="alert-warning"><strong>Impossibile eliminare:</strong> Deve rimanere almeno un utente admin nel sistema.</div>
            <div style="margin-top: 30px;"><a href="gestione_admin.php" class="btn btn-secondary">OK, torna alla lista</a></div>
        <?php else: ?>
            <form action="elimina_admin.php?id=<?php echo $id_admin; ?>" method="POST" style="margin-top: 30px;">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <button type="submit" class="btn btn-danger">Sì, elimina</button>
                <a href="gestione_admin.php" class="btn btn-secondary">Annulla</a>
            </form>
        <?php endif; ?>
    </div>
</body>
</html>