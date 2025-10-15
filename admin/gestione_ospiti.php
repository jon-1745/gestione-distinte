<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login_admin.php'); exit(); }
require_once '../db_conn.php';

$success_message = '';
if (isset($_SESSION['success_message'])) { $success_message = $_SESSION['success_message']; unset($_SESSION['success_message']); }

try {
    $ospiti = $pdo->query("SELECT id, nome, username, data_creazione FROM ospiti ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { die("Errore nel recupero degli ospiti: " . $e->getMessage()); }
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestione Ospiti</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
    <style>
        body { background-color: #f8f9fa; }
        .ospite-card { transition: all 0.2s ease-in-out; }
        .ospite-card:hover { transform: translateY(-5px); box-shadow: 0 8px 20px rgba(0,0,0,0.12); }
    </style>
</head>
<body>
    <div class="container-fluid my-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1>Gestione Ospiti</h1>
            <div>
                <a href="nuovo_ospite.php" class="btn btn-success btn-sm"><i class="bi bi-plus-lg"></i> Aggiungi Nuovo Ospite</a>
                <a href="dashboard_admin.php" class="btn btn-outline-secondary btn-sm">‹ Torna alla Dashboard</a>
            </div>
        </div>
        <?php if ($success_message): ?><div class="alert alert-success"><?php echo $success_message; ?></div><?php endif; ?>

        <div class="row mb-3">
            <div class="col-md-6">
                <input type="search" id="search-input" class="form-control" placeholder="Cerca ospite...">
            </div>
        </div>

        <div class="row g-3" id="ospiti-grid">
            <?php if (empty($ospiti)): ?>
                <div class="col-12"><p class="text-center">Nessun ospite trovato.</p></div>
            <?php else: ?>
                <?php foreach ($ospiti as $ospite): ?>
                    <div class="col-12 col-sm-6 col-md-4 col-lg-3 ospite-item">
                        <div class="card h-100 ospite-card">
                            <div class="card-body">
                                <h5 class="card-title text-primary"><i class="bi bi-person-circle me-2"></i><?php echo htmlspecialchars($ospite['nome']); ?></h5>
                                <p class="card-text text-muted">Username: <?php echo htmlspecialchars($ospite['username']); ?></p>
                            </div>
                            <div class="card-footer text-end bg-light d-flex justify-content-between align-items-center">
                                <small class="text-muted">Creato il: <?php echo (new DateTime($ospite['data_creazione']))->format('d/m/Y'); ?></small>
                                <div>
                                    <a href="modifica_ospite.php?id=<?php echo $ospite['id']; ?>" class="btn btn-sm btn-outline-primary py-0 px-1" title="Modifica">✏️</a>
                                    <a href="elimina_ospite.php?id=<?php echo $ospite['id']; ?>" class="btn btn-sm btn-outline-danger py-0 px-1" title="Elimina">🗑️</a>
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
            const ospitiGrid = document.querySelectorAll('#ospiti-grid .ospite-item');
            searchInput.addEventListener('keyup', function() {
                const filter = searchInput.value.toLowerCase();
                ospitiGrid.forEach(function(card) {
                    if ((card.textContent || card.innerText).toLowerCase().includes(filter)) {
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