<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login_admin.php'); exit(); }
require_once '../db_conn.php';

$success_message = '';
if (isset($_SESSION['success_message_sollecito'])) {
    $success_message = $_SESSION['success_message_sollecito'];
    unset($_SESSION['success_message_sollecito']);
}

$data_selezionata = $_GET['data'] ?? date('Y-m-d');

try {
    $tutti_i_terzisti = $pdo->query("SELECT id, nome, email FROM fornitori ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);

    $sql_attivi = "SELECT DISTINCT id_fornitore FROM distinte WHERE CAST(data_invio AS DATE) = ?";
    $stmt_attivi = $pdo->prepare($sql_attivi);
    $stmt_attivi->execute([$data_selezionata]);
    $ids_terzisti_attivi = $stmt_attivi->fetchAll(PDO::FETCH_COLUMN);

    // Divisione in liste attivi/inattivi
    $terzisti_attivi = []; 
    $terzisti_inattivi = [];
    foreach ($tutti_i_terzisti as $terzista) {
        if (in_array($terzista['id'], $ids_terzisti_attivi)) {
            $terzisti_attivi[] = $terzista;
        } else {
            $terzisti_inattivi[] = $terzista;
        }
    }

    
    $log_attivita_sql = "SELECT TOP 10 attore, azione, dettagli, timestamp FROM log_attivita WHERE azione = 'INVIO DISTINTA' ORDER BY timestamp DESC";
    $log_attivita = $pdo->query($log_attivita_sql)->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) { 
    die("Errore durante il recupero dei dati: " . $e->getMessage()); 
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Stato Invii</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
</head>
<body style="background-color: #f8f9fa;">
    <div class="container my-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1>Stato Invii Giornalieri</h1>
            <a href="dashboard_admin.php" class="btn btn-outline-secondary btn-sm">‹ Torna alla Dashboard</a>
        </div>
        <?php if ($success_message): ?><div class="alert alert-success"><?php echo $success_message; ?></div><?php endif; ?>

        <div class="card mb-4">
            <div class="card-body">
                <form action="stato_invii.php" method="GET" class="d-flex align-items-end gap-3">
                    <div>
                        <label for="data" class="form-label fw-bold">Mostra stato per il giorno:</label>
                        <input type="date" id="data" name="data" class="form-control" value="<?php echo htmlspecialchars($data_selezionata); ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">Mostra</button>
                </form>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="row">
                    <div class="col-md-6 mb-4 mb-md-0">
                        <div class="card h-100">
                            <div class="card-header bg-success text-white">✅ Hanno inviato</div>
                            <ul class="list-group list-group-flush">
                                <?php if (empty($terzisti_attivi)): ?><li class="list-group-item">Nessuno per ora.</li><?php else: ?>
                                    <?php foreach ($terzisti_attivi as $terzista): ?>
                                        <li class="list-group-item">
                                            <?php echo htmlspecialchars($terzista['nome']); ?>
                                            <br><small class="text-muted"><?php echo htmlspecialchars($terzista['email'] ?? 'Email non presente'); ?></small>
                                        </li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="card h-100">
                            <div class="card-header bg-danger text-white">❌ Non hanno ancora inviato</div>
                            <ul class="list-group list-group-flush">
                                <?php if (empty($terzisti_inattivi)): ?><li class="list-group-item">Tutti hanno inviato!</li><?php else: ?>
                                    <?php foreach ($terzisti_inattivi as $terzista): ?>
                                        <li class="list-group-item d-flex justify-content-between align-items-center">
                                            <div><?php echo htmlspecialchars($terzista['nome']); ?><br><small class="text-muted"><?php echo htmlspecialchars($terzista['email'] ?? 'Email non presente'); ?></small></div>
                                            <?php if (!empty($terzista['email'])): ?><a href="invia_sollecito.php?id=<?php echo $terzista['id']; ?>&data=<?php echo $data_selezionata; ?>" class="btn btn-warning btn-sm" onclick="return confirm('Inviare un sollecito via email a <?php echo htmlspecialchars($terzista['nome']); ?>?');">Invia sollecito</a><?php endif; ?>
                                        </li>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card">
                    <div class="card-header"><i class="bi bi-bell-fill me-2"></i>Feed Invio Distinte</div>
                    <ul class="list-group list-group-flush">
                        <?php if (empty($log_attivita)): ?>
                            <li class="list-group-item">Nessuna distinta ricevuta di recente.</li>
                        <?php else: ?>
                            <?php foreach($log_attivita as $log): ?>
                                <li class="list-group-item" style="font-size: 0.9em;">
                                    <p class="mb-1">📦 <strong><?php echo htmlspecialchars($log['attore']); ?></strong></p>
                                    <small class="text-muted d-flex justify-content-between">
                                        <span><?php echo htmlspecialchars($log['dettagli']); ?></span>
                                        <span><?php echo (new DateTime($log['timestamp']))->format('d/m/Y H:i'); ?></span>
                                    </small>
                                </li>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</body>
</html>