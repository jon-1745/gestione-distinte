<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login_admin.php'); exit(); }
require_once '../db_conn.php';

$success_message = '';
if (isset($_SESSION['success_message'])) { $success_message = $_SESSION['success_message']; unset($_SESSION['success_message']); }

try {
    $admins = $pdo->query("SELECT id, nome, username, email, data_creazione FROM admin ORDER BY nome ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { die("Errore nel recupero degli admin: " . $e->getMessage()); }
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestione Utenti Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
    <style>
        body { background-color: #f8f9fa; }
        .admin-card { transition: all 0.2s ease-in-out; }
        .admin-card:hover { transform: translateY(-5px); box-shadow: 0 8px 20px rgba(0,0,0,0.12); }
    </style>
</head>
<body>
    <div class="container-fluid my-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1>Gestione Utenti Admin</h1>
            <div>
                <a href="nuovo_admin.php" class="btn btn-success btn-sm"><i class="bi bi-plus-lg"></i> Aggiungi Nuovo Admin</a>
                <a href="dashboard_admin.php" class="btn btn-outline-secondary btn-sm">‹ Torna alla Dashboard</a>
            </div>
        </div>
        <?php if ($success_message): ?><div class="alert alert-success"><?php echo $success_message; ?></div><?php endif; ?>

        <div class="row mb-3">
            <div class="col-md-6">
                <input type="search" id="search-input" class="form-control" placeholder="Cerca admin...">
            </div>
        </div>

        <div class="row g-3" id="admin-grid">
            <?php if (empty($admins)): ?>
                <div class="col-12"><p class="text-center">Nessun utente admin trovato.</p></div>
            <?php else: ?>
                <?php foreach ($admins as $admin): ?>
                    <div class="col-12 col-sm-6 col-md-4 col-lg-3 admin-item">
                        <div class="card h-100 admin-card">
                            <div class="card-body">
                                <h5 class="card-title text-primary"><i class="bi bi-person-gear me-2"></i><?php echo htmlspecialchars($admin['nome']); ?></h5>
                                <p class="card-text text-muted mb-1">Username: <?php echo htmlspecialchars($admin['username']); ?></p>
                                <p class="card-text text-muted"><small>Email: <?php echo htmlspecialchars($admin['email'] ?? 'N/D'); ?></small></p>
                            </div>
                            <div class="card-footer text-end bg-light d-flex justify-content-between align-items-center">
                                <small class="text-muted">Creato il: <?php echo (new DateTime($admin['data_creazione']))->format('d/m/Y'); ?></small>
                                <div>
                                    <a href="modifica_admin.php?id=<?php echo $admin['id']; ?>" class="btn btn-sm btn-outline-primary py-0 px-1" title="Modifica">✏️</a>
                                    <?php if ($admin['id'] != $_SESSION['admin_id']): // Non puoi eliminare te stesso ?>
                                        <a href="elimina_admin.php?id=<?php echo $admin['id']; ?>" class="btn btn-sm btn-outline-danger py-0 px-1" title="Elimina">🗑️</a>
                                    <?php endif; ?>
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
            const adminGrid = document.querySelectorAll('#admin-grid .admin-item');
            searchInput.addEventListener('keyup', function() {
                const filter = searchInput.value.toLowerCase();
                adminGrid.forEach(function(card) {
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