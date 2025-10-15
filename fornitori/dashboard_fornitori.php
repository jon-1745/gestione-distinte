<?php
session_start();
if (!isset($_SESSION['fornitore_id'])) {
    header('Location: login_fornitori.php');
    exit();
}
require_once '../db_conn.php';
$id_fornitore_loggato = $_SESSION['fornitore_id'];

try {
    // Statistica: Conteggio totale
    $stmt_tot = $pdo->prepare("SELECT COUNT(*) FROM distinte WHERE id_fornitore = ?");
    $stmt_tot->execute([$id_fornitore_loggato]);
    $totale_distinte = $stmt_tot->fetchColumn();

    // Statistica: Conteggio del mese corrente
    $sql_mese = "SELECT COUNT(*) FROM distinte WHERE id_fornitore = ? AND data_carico >= DATEFROMPARTS(YEAR(GETDATE()), MONTH(GETDATE()), 1)";
    $stmt_mese = $pdo->prepare($sql_mese);
    $stmt_mese->execute([$id_fornitore_loggato]);
    $distinte_nel_mese = $stmt_mese->fetchColumn();

    // Statistica: Conteggio di oggi
    $sql_oggi_stats = "SELECT COUNT(*) FROM distinte WHERE id_fornitore = ? AND CAST(data_invio AS DATE) = CAST(GETDATE() AS DATE)";
    $stmt_oggi_stats = $pdo->prepare($sql_oggi_stats);
    $stmt_oggi_stats->execute([$id_fornitore_loggato]);
    $distinte_oggi = $stmt_oggi_stats->fetchColumn();

    // Ultime 5 attività
    $sql_ultime = "SELECT TOP 5 d.id, d.data_carico, s.nome_scarico, d.riferimenti 
                   FROM distinte d JOIN scarichi s ON d.id_scarico = s.id 
                   WHERE d.id_fornitore = ? ORDER BY d.data_invio DESC";
    $stmt_ultime = $pdo->prepare($sql_ultime);
    $stmt_ultime->execute([$id_fornitore_loggato]);
    $ultime_distinte = $stmt_ultime->fetchAll(PDO::FETCH_ASSOC);
    
    // ID delle distinte di oggi per i pulsanti di stampa
    $ids_distinte_odierne = [];
    if ($distinte_oggi > 0) {
        $sql_oggi_ids = "SELECT id FROM distinte WHERE id_fornitore = ? AND CAST(data_invio AS DATE) = CAST(GETDATE() AS DATE)";
        $stmt_oggi_ids = $pdo->prepare($sql_oggi_ids);
        $stmt_oggi_ids->execute([$id_fornitore_loggato]);
        $ids_distinte_odierne = $stmt_oggi_ids->fetchAll(PDO::FETCH_COLUMN);
    }

} catch (PDOException $e) {
    die("Errore nel recupero dei dati per la dashboard: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Terzista</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
    <style>
        body { background-color: #f8f9fa; }
        .stat-card .stat-number { font-size: 2.5rem; font-weight: bold; }
        .main-action-card { transition: all 0.2s ease-in-out; }
        .main-action-card:hover { transform: translateY(-5px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); border-color: var(--bs-primary); }
        .main-action-card h3 { color: #0d6efd; }
    </style>
</head>
<body>
    <div class="container my-4">
        <header class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
            <div class="d-flex align-items-center">
                <img src="../img/logo.png" alt="Logo Azienda" style="height: 50px;">
                <h1 class="h3 ms-3 mb-0"><?php echo htmlspecialchars($_SESSION['fornitore_nome']); ?></h1>
            </div>
            <div>
                <a href="impostazioni_fornitore.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-gear-fill"></i> Impostazioni</a>
                <a href="logout.php" class="btn btn-sm btn-outline-danger"><i class="bi bi-box-arrow-right"></i> Esci</a>
            </div>
        </header>

        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <h6 class="card-title text-muted">Distinte Inviate Oggi</h6>
                        <p class="stat-number text-success mb-0"><?php echo $distinte_oggi; ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <h6 class="card-title text-muted">Distinte Inviate (Mese)</h6>
                        <p class="stat-number text-primary mb-0"><?php echo $distinte_nel_mese; ?></p>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card h-100">
                    <div class="card-body">
                        <h6 class="card-title text-muted">Distinte Inviate (Totali)</h6>
                        <p class="stat-number text-secondary mb-0"><?php echo $totale_distinte; ?></p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-lg-8">
                <div class="row g-4">
                    <div class="col-md-6">
                        <a href="inserisci_distinte.php" class="card main-action-card h-100 text-decoration-none">
                            <div class="card-body text-center p-4"><i class="bi bi-file-earmark-plus-fill" style="font-size: 3rem; color: #0d6efd;"></i><h3 class="card-title mt-3">Inserisci Nuove Distinte</h3><p class="card-text text-muted">Compila e invia le tue distinte di carico.</p></div>
                        </a>
                    </div>
                    <div class="col-md-6">
                        <a href="storico_fornitore.php" class="card main-action-card h-100 text-decoration-none">
                            <div class="card-body text-center p-4"><i class="bi bi-archive-fill" style="font-size: 3rem; color: #6c757d;"></i><h3 class="card-title mt-3">Storico Completo</h3><p class="card-text text-muted">Cerca e ristampa documenti passati.</p></div>
                        </a>
                    </div>
                    <?php if ($distinte_oggi > 0): ?>
                    <div class="col-12">
                        <div class="card h-100">
                            <div class="card-header text-center"><i class="bi bi-printer-fill"></i> Azioni Rapide di Oggi</div>
                            <div class="card-body text-center">
                                <p class="card-text">Stampa tutti i documenti per le <strong><?php echo $distinte_oggi; ?></strong> distinte inviate oggi.</p>
                                <?php $ids_string = implode(',', $ids_distinte_odierne); ?>
                                <a href="genera_bordero.php?ids=<?php echo $ids_string; ?>" target="_blank" class="btn btn-outline-primary mt-2">Stampa Borderò</a>
                                <a href="genera_etichette.php?ids=<?php echo $ids_string; ?>" target="_blank" class="btn btn-outline-primary mt-2">Stampa Etichette</a>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-lg-4">
                <div class="card h-100">
                    <div class="card-header"><i class="bi bi-clock-history"></i> Ultime 5 Attività</div>
                    <div class="table-responsive">
                        <table class="table table-striped table-hover mb-0" style="font-size: 0.85em;">
                            <thead class="table-light"><tr><th>Data</th><th>Destinazione</th><th>Rif. DDT</th><th>Azioni</th></tr></thead>
                            <tbody>
                                <?php if(empty($ultime_distinte)): ?>
                                    <tr><td colspan="4" class="text-center p-3">Nessuna attività recente.</td></tr>
                                <?php else: ?>
                                    <?php foreach($ultime_distinte as $distinta): ?>
                                    <tr>
                                        <td><?php echo (new DateTime($distinta['data_carico']))->format('d/m/Y'); ?></td>
                                        <td><?php echo htmlspecialchars($distinta['nome_scarico']); ?></td>
                                        <td><?php echo htmlspecialchars($distinta['riferimenti']); ?></td>
                                        <td><a href="genera_bordero.php?id=<?php echo $distinta['id']; ?>" target="_blank" title="Borderò">📄</a> <a href="genera_etichette.php?id=<?php echo $distinta['id']; ?>" target="_blank" title="Etichette">📦</a></td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>