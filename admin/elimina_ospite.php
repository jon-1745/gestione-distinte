<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login_admin.php'); exit(); }
require_once '../db_conn.php';
require_once '../utils/csrf_helper.php';

$id_ospite = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_ospite <= 0) { die("ID ospite non valido."); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificaTokenCsrf();
    try {
        $pdo->prepare("DELETE FROM ospiti WHERE id = ?")->execute([$id_ospite]);
        $_SESSION['success_message'] = "Utente ospite eliminato con successo.";
    } catch (PDOException $e) {
        $_SESSION['error_message'] = "Errore durante l'eliminazione dell'utente.";
    }
    header('Location: gestione_ospiti.php');
    exit();
}

$stmt = $pdo->prepare("SELECT nome FROM ospiti WHERE id = ?");
$stmt->execute([$id_ospite]);
$ospite = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$ospite) { die("Ospite non trovato."); }
$csrf_token = generaTokenCsrf();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8"><title>Conferma Eliminazione</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style> body { display: flex; align-items: center; justify-content: center; min-height: 100vh; background-color: #f8f9fa; } .confirmation-container { max-width: 500px; text-align: center; } </style>
</head>
<body>
    <div class="confirmation-container">
        <div class="card p-4">
            <h1 class="h3">Attenzione!</h1>
            <p class="my-3">Sei sicuro di voler eliminare l'utente ospite "<strong><?php echo htmlspecialchars($ospite['nome']); ?></strong>"? L'azione è irreversibile.</p>
            <form action="elimina_ospite.php?id=<?php echo $id_ospite; ?>" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <a href="gestione_ospiti.php" class="btn btn-secondary">Annulla</a>
                <button type="submit" class="btn btn-danger">Sì, elimina</button>
            </form>
        </div>
    </div>
</body>
</html>