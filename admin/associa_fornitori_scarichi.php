<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login_admin.php'); exit(); }
require_once '../db_conn.php';

$success_message = ''; $error_message = '';

if (isset($_SESSION['success_message_assoc'])) {
    $success_message = $_SESSION['success_message_assoc'];
    unset($_SESSION['success_message_assoc']);
}

// Controlliamo da quale pagina arriva l'utente per impostare il link "Indietro"
$referer = $_SERVER['HTTP_REFERER'] ?? '';
$back_link = 'dashboard_admin.php'; // Link di default
$back_text = 'Torna alla Dashboard';

// La funzione str_contains() controlla se una stringa ne contiene un'altra
if (str_contains($referer, 'gestione_fornitori.php')) {
    $back_link = 'gestione_fornitori.php';
    $back_text = 'Torna alla Lista Terzisti';
}

$fornitori = $pdo->query("SELECT id, nome FROM fornitori ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
$id_fornitore_selezionato = $_GET['id_fornitore'] ?? null;
$fornitore_selezionato = null;
$tutti_gli_scarichi = [];
$scarichi_associati_ids = [];

if ($id_fornitore_selezionato) {
    $stmt_fornitore = $pdo->prepare("SELECT id, nome FROM fornitori WHERE id = ?");
    $stmt_fornitore->execute([$id_fornitore_selezionato]);
    $fornitore_selezionato = $stmt_fornitore->fetch(PDO::FETCH_ASSOC);
    
    $tutti_gli_scarichi = $pdo->query("SELECT id, nome_scarico FROM scarichi ORDER BY nome_scarico")->fetchAll(PDO::FETCH_ASSOC);
    
    $stmt_associati = $pdo->prepare("SELECT id_scarico FROM fornitori_scarichi WHERE id_fornitore = ?");
    $stmt_associati->execute([$id_fornitore_selezionato]);
    $scarichi_associati_ids = $stmt_associati->fetchAll(PDO::FETCH_COLUMN);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_fornitore'])) {
    $id_fornitore_da_salvare = $_POST['id_fornitore'];
    $scarichi_selezionati = $_POST['scarichi'] ?? [];
    
    $pdo->beginTransaction();
    try {
        $pdo->prepare("DELETE FROM fornitori_scarichi WHERE id_fornitore = ?")->execute([$id_fornitore_da_salvare]);
        if (!empty($scarichi_selezionati)) {
            $stmt_assoc = $pdo->prepare("INSERT INTO fornitori_scarichi (id_fornitore, id_scarico) VALUES (?, ?)");
            foreach ($scarichi_selezionati as $id_scarico) {
                $stmt_assoc->execute([$id_fornitore_da_salvare, $id_scarico]);
            }
        }
        $pdo->commit();
        $_SESSION['success_message_assoc'] = "Associazioni aggiornate con successo!";
        $nome_fornitore_log = $pdo->query("SELECT nome FROM fornitori WHERE id = $id_fornitore_da_salvare")->fetchColumn();
        header('Location: associa_fornitori_scarichi.php?id_fornitore=' . $id_fornitore_da_salvare);
        exit();
    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = "Errore durante il salvataggio: " . $e->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Associa Terzisti a Scarichi</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
    <style> body { background-color: #f8f9fa; } </style>
</head>
<body>
    <div class="container my-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1>Associa Terzisti a Scarichi</h1>
            <a href="<?php echo $back_link; ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> <?php echo $back_text; ?></a>
        </div>

        <?php if ($success_message): ?><div class="alert alert-success"><?php echo $success_message; ?></div><?php endif; ?>
        <?php if ($error_message): ?><div class="alert alert-danger"><?php echo $error_message; ?></div><?php endif; ?>

        <div class="card">
            <div class="card-body">
                <form action="associa_fornitori_scarichi.php" method="GET" class="row g-3 align-items-end">
                    <div class="col-md-6">
                        <label for="id_fornitore" class="form-label fw-bold">Seleziona un terzista da configurare</label>
                        <select name="id_fornitore" id="id_fornitore" class="form-select">
                            <option value="">-- Scegli un terzista --</option>
                            <?php foreach ($fornitori as $fornitore): ?>
                                <option value="<?php echo $fornitore['id']; ?>" <?php if ($fornitore['id'] == $id_fornitore_selezionato) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($fornitore['nome']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-auto">
                        <button type="submit" class="btn btn-primary">Carica Destinazioni</button>
                    </div>
                </form>
            </div>
        </div>

        <?php if ($fornitore_selezionato): ?>
            <form action="associa_fornitori_scarichi.php" method="POST">
                <input type="hidden" name="id_fornitore" value="<?php echo $fornitore_selezionato['id']; ?>">
                <div class="card mt-4">
                    <div class="card-header">
                        <h3 class="h5 mb-0">Destinazioni per: <?php echo htmlspecialchars($fornitore_selezionato['nome']); ?></h3>
                    </div>
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <input type="search" id="search-input" class="form-control w-50" placeholder="Cerca destinazione...">
                            <div>
                                <button type="button" class="btn btn-secondary btn-sm" id="select-all">Seleziona Tutti</button>
                                <button type="button" class="btn btn-secondary btn-sm" id="deselect-all">Deseleziona Tutti</button>
                            </div>
                        </div>
                        <div class="row" id="destinazioni-list" style="max-height: 400px; overflow-y: auto;">
                            <?php foreach ($tutti_gli_scarichi as $scarico): ?>
                                <div class="col-md-6 destinazione-item">
                                    <div class="form-check mb-2">
                                        <input class="form-check-input" type="checkbox" name="scarichi[]" value="<?php echo $scarico['id']; ?>" id="scarico-<?php echo $scarico['id']; ?>"
                                            <?php if (in_array($scarico['id'], $scarichi_associati_ids)) echo 'checked'; ?>>
                                        <label class="form-check-label" for="scarico-<?php echo $scarico['id']; ?>">
                                            <?php echo htmlspecialchars($scarico['nome_scarico']); ?>
                                        </label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="card-footer text-end">
                        <button type="submit" class="btn btn-primary">Salva Associazioni</button>
                    </div>
                </div>
            </form>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <?php if ($fornitore_selezionato): ?>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('search-input');
            const destinazioniList = document.querySelectorAll('#destinazioni-list .destinazione-item');
            searchInput.addEventListener('keyup', function() {
                const filter = searchInput.value.toLowerCase();
                destinazioniList.forEach(function(item) {
                    const label = item.querySelector('label');
                    const text = label.textContent || label.innerText;
                    if (text.toLowerCase().includes(filter)) {
                        item.style.display = '';
                    } else {
                        item.style.display = 'none';
                    }
                });
            });
            document.getElementById('select-all').addEventListener('click', function() {
                destinazioniList.forEach(function(item) {
                    if (item.style.display !== 'none') {
                        item.querySelector('input[type="checkbox"]').checked = true;
                    }
                });
            });
            document.getElementById('deselect-all').addEventListener('click', function() {
                destinazioniList.forEach(function(item) {
                    if (item.style.display !== 'none') {
                        item.querySelector('input[type="checkbox"]').checked = false;
                    }
                });
            });
        });
    </script>
    <?php endif; ?>
</body>
</html>