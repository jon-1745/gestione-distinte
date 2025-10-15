<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login_admin.php'); exit(); }
require_once '../db_conn.php';
require_once '../utils/csrf_helper.php';

$success_message = ''; $error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificaTokenCsrf();
    try {
        $pdo->beginTransaction();
        
        if (isset($_POST['salva_stato'])) {
            $stato_notifiche = isset($_POST['notifiche_attive']) ? '1' : '0';
            $pdo->prepare("UPDATE impostazioni_sistema SET valore = ? WHERE chiave = 'email_notifiche_attive'")->execute([$stato_notifiche]);
            $success_message = "Stato del servizio aggiornato.";
        }
        
        if (isset($_POST['aggiungi_email'])) {
            if (!empty(trim($_POST['nuova_email']))) {
                $nuova_email = trim($_POST['nuova_email']);
                if (!filter_var($nuova_email, FILTER_VALIDATE_EMAIL)) {
                    throw new Exception("L'indirizzo email inserito non è valido.");
                }
                // Logica compatibile: prima controlla se esiste, poi inserisce.
                $stmt_check = $pdo->prepare("SELECT id FROM email_notifiche WHERE email = ?");
                $stmt_check->execute([$nuova_email]);
                if (!$stmt_check->fetch()) {
                    $pdo->prepare("INSERT INTO email_notifiche (email) VALUES (?)")->execute([$nuova_email]);
                }
                $success_message = "Destinatario aggiunto con successo.";
            } else {
                $error_message = "Il campo email non può essere vuoto.";
            }
        }
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = $e->getMessage();
    }
}

if (isset($_GET['elimina_email'])) {
    try {
        $pdo->prepare("DELETE FROM email_notifiche WHERE id = ?")->execute([(int)$_GET['elimina_email']]);
        $_SESSION['success_message_email'] = "Destinatario eliminato con successo.";
        header('Location: impostazioni_email.php');
        exit();
    } catch (PDOException $e) { $error_message = "Errore durante l'eliminazione."; }
}
if(isset($_SESSION['success_message_email'])) { $success_message = $_SESSION['success_message_email']; unset($_SESSION['success_message_email']); }

$impostazioni = $pdo->query("SELECT chiave, valore FROM impostazioni_sistema")->fetchAll(PDO::FETCH_KEY_PAIR);
$destinatari = $pdo->query("SELECT id, email FROM email_notifiche ORDER BY email")->fetchAll(PDO::FETCH_ASSOC);
$notifiche_attive = !empty($impostazioni['email_notifiche_attive']) && $impostazioni['email_notifiche_attive'] == '1';
$csrf_token = generaTokenCsrf();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8"><title>Impostazioni Notifiche Email</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
    <style>body { background-color: #f8f9fa; }</style>
</head>
<body>
    <div class="container my-4" style="max-width: 900px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1>Impostazioni Notifiche Email</h1>
            <a href="dashboard_admin.php" class="btn btn-outline-secondary btn-sm">‹ Torna alla Dashboard</a>
        </div>
        <?php if ($success_message): ?><div class="alert alert-success"><?php echo $success_message; ?></div><?php endif; ?>
        <?php if ($error_message): ?><div class="alert alert-danger"><?php echo $error_message; ?></div><?php endif; ?>

        <div class="card mb-4">
            <div class="card-header"><h4>Stato del Servizio</h4></div>
            <div class="card-body">
                <form action="impostazioni_email.php" method="POST">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <div class="form-check form-switch form-check-lg">
                        <input class="form-check-input" type="checkbox" role="switch" id="notifiche_attive" name="notifiche_attive" <?php if ($notifiche_attive) echo 'checked'; ?>>
                        <label class="form-check-label" for="notifiche_attive">
                            Notifiche email per nuove distinte 
                            <?php if ($notifiche_attive): ?><span class="badge bg-success">ATTIVE</span><?php else: ?><span class="badge bg-danger">NON ATTIVE</span><?php endif; ?>
                        </label>
                    </div>
                    <div class="mt-3"><button type="submit" name="salva_stato" class="btn btn-primary">Salva Stato</button></div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h4>Gestione Destinatari</h4></div>
            <div class="card-body">
                <form action="impostazioni_email.php" method="POST" class="mb-3">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <label for="nuova_email" class="form-label">Aggiungi un nuovo indirizzo email</label>
                    <div class="input-group">
                        <input type="email" class="form-control" id="nuova_email" name="nuova_email" placeholder="nome@esempio.com">
                        <button class="btn btn-primary" type="submit" name="aggiungi_email">Aggiungi</button>
                    </div>
                </form>
                <hr>
                <p><strong>Destinatari attuali:</strong></p>
                <ul class="list-group">
                    <?php if(empty($destinatari)): ?><li class="list-group-item">Nessun destinatario configurato.</li><?php else: ?>
                        <?php foreach ($destinatari as $destinatario): ?>
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <?php echo htmlspecialchars($destinatario['email']); ?>
                                <a href="impostazioni_email.php?elimina_email=<?php echo $destinatario['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Sei sicuro?');">Elimina</a>
                            </li>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </div>
</body>
</html>