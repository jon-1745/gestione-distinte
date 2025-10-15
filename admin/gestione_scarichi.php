<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login_admin.php'); exit(); }
require_once '../db_conn.php';

$success_message = '';
if (isset($_SESSION['success_message'])) { $success_message = $_SESSION['success_message']; unset($_SESSION['success_message']); }

try {
    $scarichi = $pdo->query("SELECT * FROM scarichi ORDER BY nome_scarico ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { die("Errore nel recupero delle destinazioni: " . $e->getMessage()); }
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestione Scarichi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
    <style>
        body { background-color: #f8f9fa; }
        .scarico-card {
            font-size: 13px;
            transition: all 0.2s ease-in-out;
        }
        .scarico-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px M20px rgba(0,0,0,0.12);
        }
        .scarico-card .card-body { padding: 0.5rem; }
        .scarico-card .card-title { font-size: 1em; font-weight: bold; margin-bottom: 0.25rem; }
        .scarico-card .card-text { font-size: 0.9em; line-height: 1.2; margin-bottom: 0.25rem; }
        .scarico-card .card-footer { padding: 0.4rem 0.5rem; }
        .scarico-card .badge { font-size: 0.8em; }
    </style>
</head>
<body>
    <div class="container-fluid my-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1>Gestione Scarichi (Destinazioni)</h1>
            <div>
                <a href="nuovo_scarico.php" class="btn btn-success btn-sm"><i class="bi bi-plus-lg"></i> Aggiungi Nuova Destinazione</a>
                <a href="dashboard_admin.php" class="btn btn-outline-secondary btn-sm">‹ Torna alla Dashboard</a>
            </div>
        </div>
        <?php if ($success_message): ?><div class="alert alert-success"><?php echo $success_message; ?></div><?php endif; ?>
        
        <div class="row mb-3">
            <div class="col-md-6">
                <input type="search" id="search-input" class="form-control" placeholder="Cerca destinazione...">
            </div>
        </div>

        <div class="row g-3" id="scarichi-grid">
            <?php if (empty($scarichi)): ?>
                <div class="col-12"><p class="text-center">Nessuna destinazione trovata.</p></div>
            <?php else: ?>
                <?php foreach ($scarichi as $scarico): ?>
                    <div class="col-12 col-sm-6 col-md-4 col-lg-3 col-xl-2 scarico-item">
                        <div class="card h-100 scarico-card">
                            <div class="card-body">
                                <h5 class="card-title text-primary"><?php echo htmlspecialchars($scarico['nome_scarico']); ?></h5>
                                <p class="card-text mb-1">
                                    <i class="bi bi-geo-alt-fill me-1 text-muted"></i>
                                    <?php echo !empty($scarico['indirizzo']) ? htmlspecialchars($scarico['indirizzo']) : '<span class="text-muted fst-italic">N/D</span>'; ?>
                                </p>
                                <p class="card-text">
                                    <small class="text-muted"><?php echo htmlspecialchars($scarico['citta']); ?> (<?php echo htmlspecialchars($scarico['provincia']); ?>)</small>
                                </p>
                            </div>
                            <div class="card-footer text-end bg-light d-flex justify-content-between align-items-center">
                                <span class="badge bg-dark">Giro: <?php echo htmlspecialchars($scarico['giro']); ?></span>
                                <div>
                                    <a href="modifica_scarico.php?id=<?php echo $scarico['id']; ?>" class="btn btn-sm btn-outline-primary py-0 px-1" title="Modifica">✏️</a>
                                    <a href="elimina_scarico.php?id=<?php echo $scarico['id']; ?>" class="btn btn-sm btn-outline-danger py-0 px-1" title="Elimina">🗑️</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('search-input');
            const scarichiGrid = document.querySelectorAll('#scarichi-grid .scarico-item');
            searchInput.addEventListener('keyup', function() {
                const filter = searchInput.value.toLowerCase();
                scarichiGrid.forEach(function(card) {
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