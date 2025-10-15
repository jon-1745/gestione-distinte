<?php
session_start();
if (!isset($_SESSION['fornitore_id'])) {
    header('Location: login_fornitori.php');
    exit();
}
require_once '../db_conn.php';
$id_fornitore_loggato = $_SESSION['fornitore_id'];
$success_message = '';
$error_message = '';

try {
    $stmt_fornitore = $pdo->prepare("SELECT * FROM fornitori WHERE id = ?");
    $stmt_fornitore->execute([$id_fornitore_loggato]);
    $fornitore_data = $stmt_fornitore->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) { die("Errore nel recupero dati fornitore."); }


if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->beginTransaction();
    try {
        // --- 1. Gestione Dati di Contatto ---
        $email = trim($_POST['email']);
        $telefono = trim($_POST['telefono']);
        
        if ($email != $fornitore_data['email']) {
            $stmt_check = $pdo->prepare("SELECT id FROM fornitori WHERE email = ? AND id != ?");
            $stmt_check->execute([$email, $id_fornitore_loggato]);
            if ($stmt_check->fetch()) {
                throw new Exception("L'email inserita è già utilizzata da un altro account.");
            }
        }
        
        // --- 2. Gestione Password ---
        $vecchia_password = $_POST['vecchia_password'];
        $nuova_password = $_POST['nuova_password'];
        $conferma_nuova_password = $_POST['conferma_nuova_password'];
        $password_sql_part = '';
        $params_password = [];
        
        if (!empty($nuova_password)) {
            if (!password_verify($vecchia_password, $fornitore_data['password'])) {
                throw new Exception("La 'Password Attuale' inserita non è corretta.");
            }
            if ($nuova_password !== $conferma_nuova_password) {
                throw new Exception("La nuova password e la sua conferma non coincidono.");
            }
            $password_sql_part = ", password = ?";
            $params_password[] = password_hash($nuova_password, PASSWORD_BCRYPT);
        }

        // --- 3. Aggiornamento Dati Fornitore ---
        $sql_update_fornitore = "UPDATE fornitori SET email = ?, telefono = ? {$password_sql_part} WHERE id = ?";
        $params_fornitore = array_merge([$email, $telefono], $params_password, [$id_fornitore_loggato]);
        $pdo->prepare($sql_update_fornitore)->execute($params_fornitore);

        // --- 4. Gestione Destinazioni Predefinite ---
        $scarichi_predefiniti = $_POST['scarichi_predefiniti'] ?? [];
        $pdo->prepare("UPDATE fornitori_scarichi SET predefinito = 0 WHERE id_fornitore = ?")->execute([$id_fornitore_loggato]);
        if (!empty($scarichi_predefiniti)) {
            $stmt_assoc = $pdo->prepare("UPDATE fornitori_scarichi SET predefinito = 1 WHERE id_fornitore = ? AND id_scarico = ?");
            foreach ($scarichi_predefiniti as $id_scarico) {
                $stmt_assoc->execute([$id_fornitore_loggato, (int)$id_scarico]);
            }
        }
        
        $pdo->commit();
        $success_message = "Impostazioni salvate con successo!";
        $stmt_fornitore->execute([$id_fornitore_loggato]);
        $fornitore_data = $stmt_fornitore->fetch(PDO::FETCH_ASSOC);

    } catch (Exception $e) {
        $pdo->rollBack();
        $error_message = $e->getMessage();
    }
}

try {
    $sql = "SELECT s.id, s.nome_scarico, fs.predefinito FROM scarichi s JOIN fornitori_scarichi fs ON s.id = fs.id_scarico WHERE fs.id_fornitore = ? ORDER BY s.nome_scarico";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$id_fornitore_loggato]);
    $destinazioni = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { die("Errore nel recupero delle destinazioni."); }
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8"><title>Impostazioni</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
    <style> body { background-color: #f8f9fa; } </style>
</head>
<body>
    <div class="container my-4" style="max-width: 900px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1>Impostazioni di <?php echo htmlspecialchars($fornitore_data['nome']); ?></h1>
            <a href="dashboard_fornitori.php" class="btn btn-outline-secondary btn-sm">‹ Torna alla Dashboard</a>
        </div>

        <?php if ($success_message): ?><div class="alert alert-success"><?php echo $success_message; ?></div><?php endif; ?>
        <?php if ($error_message): ?><div class="alert alert-danger"><?php echo $error_message; ?></div><?php endif; ?>

        <form action="impostazioni_fornitore.php" method="POST">
            <div class="card mb-4">
                <div class="card-header"><h4>Cambia Password</h4></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-4"><label for="vecchia_password" class="form-label">Password Attuale</label><input type="password" class="form-control password-input" id="vecchia_password" name="vecchia_password" placeholder="Richiesta per modificare"></div>
                        <div class="col-md-4"><label for="nuova_password" class="form-label">Nuova Password</label><input type="password" class="form-control password-input" id="nuova_password" name="nuova_password" placeholder="Lascia vuoto per non cambiare"></div>
                        <div class="col-md-4"><label for="conferma_nuova_password" class="form-label">Conferma Nuova Password</label><input type="password" class="form-control password-input" id="conferma_nuova_password" name="conferma_nuova_password"></div>
                    </div>
                    <div class="form-check mt-2"><input class="form-check-input" type="checkbox" id="togglePassword"><label class="form-check-label" for="togglePassword">Mostra password</label></div>
                </div>
            </div>

            <div class="card mb-4">
                <div class="card-header"><h4>Modifica Dati di Contatto</h4></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6"><label for="email" class="form-label">Email</label><input type="email" class="form-control" id="email" name="email" value="<?php echo htmlspecialchars($fornitore_data['email']); ?>"></div>
                        <div class="col-md-6"><label for="telefono" class="form-label">Telefono</label><input type="text" class="form-control" id="telefono" name="telefono" value="<?php echo htmlspecialchars($fornitore_data['telefono']); ?>"></div>
                    </div>
                </div>
            </div>
            
            <div class="card mb-4">
                <div class="card-header"><h4>Destinazioni Predefinite</h4></div>
                <div class="card-body">
                    <p class="text-muted">Seleziona le destinazioni che vuoi trovare pre-caricate nella dashboard.</p>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <input type="search" id="search-input" class="form-control w-50" placeholder="Cerca destinazione...">
                        <div><button type="button" class="btn btn-secondary btn-sm" id="select-all">Seleziona Tutti</button> <button type="button" class="btn btn-secondary btn-sm" id="deselect-all">Deseleziona Tutti</button></div>
                    </div>
                    <div class="row" id="destinazioni-list" style="max-height: 200px; overflow-y: auto;">
                        <?php foreach ($destinazioni as $destinazione): ?>
                            <div class="col-md-6 destinazione-item">
                                <div class="form-check mb-2">
                                    <input class="form-check-input" type="checkbox" name="scarichi_predefiniti[]" value="<?php echo $destinazione['id']; ?>" id="scarico-<?php echo $destinazione['id']; ?>" <?php if ($destinazione['predefinito']) echo 'checked'; ?>>
                                    <label class="form-check-label" for="scarico-<?php echo $destinazione['id']; ?>"><?php echo htmlspecialchars($destinazione['nome_scarico']); ?></label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <div class="text-end"><button type="submit" class="btn btn-primary btn-lg">Salva Tutte le Impostazioni</button></div>
        </form>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('search-input');
            const destinazioniList = document.querySelectorAll('#destinazioni-list .destinazione-item');
            if (searchInput) {
                searchInput.addEventListener('keyup', function() {
                    const filter = searchInput.value.toLowerCase();
                    destinazioniList.forEach(function(item) {
                        const label = item.querySelector('label');
                        const text = label.textContent || label.innerText;
                        if (text.toLowerCase().includes(filter)) { item.style.display = ''; } 
                        else { item.style.display = 'none'; }
                    });
                });
            }
            document.getElementById('select-all')?.addEventListener('click', function() {
                destinazioniList.forEach(function(item) { if (item.style.display !== 'none') { item.querySelector('input[type="checkbox"]').checked = true; } });
            });
            document.getElementById('deselect-all')?.addEventListener('click', function() {
                destinazioniList.forEach(function(item) { if (item.style.display !== 'none') { item.querySelector('input[type="checkbox"]').checked = false; } });
            });
            document.getElementById('togglePassword')?.addEventListener('change', function() {
                document.querySelectorAll('.password-input').forEach(input => input.type = this.checked ? 'text' : 'password');
            });
        });
    </script>
</body>
</html>