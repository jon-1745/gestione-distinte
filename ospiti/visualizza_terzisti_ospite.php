<?php
session_start();
if (!isset($_SESSION['ospite_id'])) {
    header('Location: login_ospite.php');
    exit();
}
require_once '../db_conn.php';

try {
    $sql = "SELECT f.id, f.nome, f.username, f.citta, f.provincia, f.email, f.telefono, f.indirizzo, f.cap, f.nazione, f.giro, COUNT(d.id) AS numero_distinte, MAX(d.data_invio) AS ultima_distinta
            FROM fornitori f
            LEFT JOIN distinte d ON f.id = d.id_fornitore
            GROUP BY f.id, f.nome, f.username, f.citta, f.provincia, f.email, f.telefono, f.indirizzo, f.cap, f.nazione, f.giro
            ORDER BY f.nome ASC";
    $stmt = $pdo->query($sql);
    $terzisti = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Errore nel recupero dei terzisti: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Elenco Terzisti</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
    <style>
        body { background-color: #f8f9fa; }
        .terzista-card {
            transition: all 0.2s ease-in-out;
        }
        .terzista-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.12);
        }
        .terzista-card .card-body { padding: 0.8rem; } /* Mantiene il padding ridotto */
        .terzista-card .card-title { font-size: 1.1em; } /* Testo del titolo tornato più grande */
        .terzista-card .card-subtitle { font-size: 0.9em; } /* Sottotitolo tornato più grande */
        .terzista-card ul { font-size: 0.9em; } /* Testo dei dettagli tornato più grande */
        .terzista-card hr { margin: 0.7rem 0; } /* Margine della riga intermedio */
    </style>
</head>
<body>
    <div class="container-fluid my-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1>Elenco Terzisti</h1>
            <a href="dashboard_ospite.php" class="btn btn-outline-secondary btn-sm">‹ Torna alla Dashboard</a>
        </div>

        <div class="row mb-3">
            <div class="col-md-6">
                <input type="search" id="search-input" class="form-control" placeholder="Cerca terzista per nome o città...">
            </div>
        </div>

        <div class="row g-3" id="terzisti-grid">
            <?php if (empty($terzisti)): ?>
                <div class="col-12"><p class="text-center">Nessun terzista trovato.</p></div>
            <?php else: ?>
                <?php foreach ($terzisti as $terzista): ?>
                    <div class="col-12 col-md-6 col-lg-4 col-xl-3 col-xxl-2 terzista-item">
                        <div class="card h-100 terzista-card">
                            <div class="card-body d-flex flex-column">
                                <h5 class="card-title text-primary"><?php echo htmlspecialchars($terzista['nome']); ?></h5>
                                <h6 class="card-subtitle mb-2 text-muted"><?php echo htmlspecialchars($terzista['citta'] . (!empty($terzista['provincia']) ? ' (' . $terzista['provincia'] . ')' : '')); ?></h6>
                                <hr>
                                <ul class="list-unstyled mb-2">
                                    <li class="mb-1"><i class="bi bi-geo-alt-fill me-2 text-muted"></i><?php echo !empty($terzista['indirizzo']) ? htmlspecialchars($terzista['indirizzo']) : '<span class="text-muted fst-italic">N/D</span>'; ?></li>
                                    <li class="mb-1"><i class="bi bi-envelope-fill me-2 text-muted"></i><?php echo !empty($terzista['email']) ? htmlspecialchars($terzista['email']) : '<span class="text-muted fst-italic">N/D</span>'; ?></li>
                                    <li class="mb-1"><i class="bi bi-telephone-fill me-2 text-muted"></i><?php echo !empty($terzista['telefono']) ? htmlspecialchars($terzista['telefono']) : '<span class="text-muted fst-italic">N/D</span>'; ?></li>
                                    <li class="mb-1"><i class="bi bi-truck me-2 text-muted"></i>Giro: <strong><?php echo !empty($terzista['giro']) ? htmlspecialchars($terzista['giro']) : '<span class="text-muted fst-italic">N/D</span>'; ?></strong></li>
                                </ul>
                                <div class="mt-auto">
                                    <hr>
                                    <div class="d-flex justify-content-between text-muted small">
                                        <span><i class="bi bi-box-seam-fill me-1"></i>Distinte: <strong><?php echo $terzista['numero_distinte']; ?></strong></span>
                                        <span><i class="bi bi-clock-history me-1"></i>Ultimo invio:
                                            <strong>
                                                <?php if ($terzista['ultima_distinta']): ?>
                                                    <?php echo (new DateTime($terzista['ultima_distinta']))->format('d/m/Y'); ?>
                                                <?php else: ?>
                                                    N/D
                                                <?php endif; ?>
                                            </strong>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('search-input');
            const terzistiGrid = document.getElementById('terzisti-grid').querySelectorAll('.terzista-item');
            searchInput.addEventListener('keyup', function() {
                const filter = searchInput.value.toLowerCase();
                terzistiGrid.forEach(function(card) {
                    const text = card.textContent || card.innerText;
                    if (text.toLowerCase().includes(filter)) {
                        card.style.display = '';
                    } else {
                        card.style.display = 'none';
                    }
                });
            });
        });
    </script>
</body>
</html>