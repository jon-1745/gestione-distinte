<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login_admin.php');
    exit();
}
require_once '../db_conn.php';
require_once '../utils/csrf_helper.php';
$id_fornitore = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_fornitore <= 0) {
    die("ID terzista non valido.");
}
$error_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificaTokenCsrf();
    $nome = trim($_POST['nome']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];
    $giro = trim($_POST['giro']);
    $email = !empty(trim($_POST['email'])) ? trim($_POST['email']) : null;
    $indirizzo = trim($_POST['indirizzo']);
    $citta = trim($_POST['citta']);
    $cap = trim($_POST['cap']);
    $provincia = trim($_POST['provincia']);
    $nazione = trim($_POST['nazione']);
    $telefono = trim($_POST['telefono']);

    if (empty($nome) || empty($username)) {
        $error_message = "Nome e Username sono campi obbligatori.";
    } elseif (!empty($password) && $password !== $password_confirm) {
        $error_message = "Le password non coincidono.";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM fornitori WHERE (username = ? OR (email IS NOT NULL AND email = ?)) AND id != ?");
        $stmt->execute([$username, $email, $id_fornitore]);
        if ($stmt->fetch()) {
            $error_message = "Username o email già esistenti per un altro terzista.";
        }
    }
    if (empty($error_message)) {
        try {
            if (!empty($password)) {
                $password_hash = password_hash($password, PASSWORD_BCRYPT);
                $sql = "UPDATE fornitori SET nome=?, username=?, password=?, email=?, indirizzo=?, citta=?, cap=?, provincia=?, nazione=?, telefono=?, giro=? WHERE id=?";
                $params = [$nome, $username, $password_hash, $email, $indirizzo, $citta, $cap, $provincia, $nazione, $telefono, $giro, $id_fornitore];
            } else {
                $sql = "UPDATE fornitori SET nome=?, username=?, email=?, indirizzo=?, citta=?, cap=?, provincia=?, nazione=?, telefono=?, giro=? WHERE id=?";
                $params = [$nome, $username, $email, $indirizzo, $citta, $cap, $provincia, $nazione, $telefono, $giro, $id_fornitore];
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $_SESSION['success_message'] = "Terzista '{$nome}' aggiornato con successo!";
            $log_attore = "Admin: " . ($_SESSION['admin_username'] ?? 'sconosciuto');
            $log_azione = "MODIFICA TERZISTA";
            $log_dettagli = "Aggiornati i dati del terzista: {$nome} (ID: {$id_fornitore})";
            $pdo->prepare("INSERT INTO log_attivita (attore, azione, dettagli) VALUES (?, ?, ?)")->execute([$log_attore, $log_azione, $log_dettagli]);
            header('Location: gestione_fornitori.php');
            exit();
        } catch (PDOException $e) {
            $error_message = "Errore nell'aggiornamento del terzista: " . $e->getMessage();
        }
    }
}
try {
    $stmt = $pdo->prepare("SELECT * FROM fornitori WHERE id = ?");
    $stmt->execute([$id_fornitore]);
    $fornitore = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$fornitore) {
        die("Terzista non trovato.");
    }
} catch (PDOException $e) {
    die("Errore nel recupero dati del terzista.");
}
$csrf_token = generaTokenCsrf();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifica Terzista</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
    <style>
        body { background-color: #f8f9fa; }
        .show-password { display: flex; align-items: center; margin-top: 10px; font-size: 14px; }
        .show-password input { margin-right: 8px; }
    </style>
</head>
<body>
    <div class="container my-4" style="max-width: 900px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="mb-0">Modifica Terzista</h1>
            <a href="gestione_fornitori.php" class="btn btn-outline-secondary btn-sm">‹ Torna alla Lista</a>
        </div>

        <?php if ($error_message): ?><div class="alert alert-danger"><?php echo $error_message; ?></div><?php endif; ?>

        <form action="modifica_fornitore.php?id=<?php echo $id_fornitore; ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <div class="card">
                <div class="card-body">
                    <fieldset class="mb-4"><legend class="fs-5 fw-bold border-bottom pb-2 mb-3">Dati Anagrafici e Contatto</legend>
                        <div class="row g-3">
                            <div class="col-md-5"><label class="form-label">Nome / Ragione Sociale *</label><input type="text" class="form-control" name="nome" value="<?php echo htmlspecialchars($_POST['nome'] ?? $fornitore['nome']); ?>" required></div>
                            <div class="col-md-2"><label class="form-label">Giro</label><input type="text" class="form-control" name="giro" value="<?php echo htmlspecialchars($_POST['giro'] ?? $fornitore['giro']); ?>"></div>
                            <div class="col-md-2"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? $fornitore['email']); ?>"></div>
                            <div class="col-md-3"><label class="form-label">Telefono</label><input type="text" class="form-control" name="telefono" value="<?php echo htmlspecialchars($_POST['telefono'] ?? $fornitore['telefono']); ?>"></div>
                            <div class="col-md-6"><label class="form-label">Indirizzo</label><input type="text" class="form-control" name="indirizzo" value="<?php echo htmlspecialchars($_POST['indirizzo'] ?? $fornitore['indirizzo']); ?>"></div>
                            <div class="col-md-2"><label class="form-label">Città</label><input type="text" class="form-control" name="citta" value="<?php echo htmlspecialchars($_POST['citta'] ?? $fornitore['citta']); ?>"></div>
                            <div class="col-md-1"><label class="form-label">CAP</label><input type="text" class="form-control" name="cap" value="<?php echo htmlspecialchars($_POST['cap'] ?? $fornitore['cap']); ?>"></div>
                            <div class="col-md-1"><label class="form-label">Prov.</label><input type="text" class="form-control" name="provincia" maxlength="2" value="<?php echo htmlspecialchars($_POST['provincia'] ?? $fornitore['provincia']); ?>"></div>
                            <div class="col-md-2"><label class="form-label">Nazione</label><input type="text" class="form-control" name="nazione" value="<?php echo htmlspecialchars($_POST['nazione'] ?? $fornitore['nazione']); ?>"></div>
                        </div>
                    </fieldset>
                    <fieldset><legend class="fs-5 fw-bold border-bottom pb-2 mb-3">Credenziali di Accesso</legend>
                         <div class="row g-3">
                            <div class="col-md-4"><label class="form-label">Username *</label><input type="text" class="form-control" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? $fornitore['username']); ?>" required></div>
                            <div class="col-md-4"><label class="form-label">Nuova Password</label><input type="password" class="form-control password-input" name="password" placeholder="Lascia vuoto per non modificare"></div>
                            <div class="col-md-4"><label class="form-label">Conferma Nuova Password</label><input type="password" class="form-control password-input" name="password_confirm"></div>
                        </div>
                        <div class="show-password form-check"><input type="checkbox" class="form-check-input" id="togglePassword"><label class="form-check-label" for="togglePassword">Mostra password</label></div>
                    </fieldset>
                </div>
                <div class="card-footer text-end">
                    <a href="gestione_fornitori.php" class="btn btn-secondary">Annulla</a>
                    <button type="submit" class="btn btn-primary">Salva Modifiche</button>
                </div>
            </div>
        </form>
    </div>
    <script>
        document.getElementById('togglePassword')?.addEventListener('change', function() {
            document.querySelectorAll('.password-input').forEach(input => input.type = this.checked ? 'text' : 'password');
        });
    </script>
</body>
</html>