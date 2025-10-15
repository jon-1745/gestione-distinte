<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login_admin.php'); exit(); }
require_once '../db_conn.php';
require_once '../utils/csrf_helper.php';

$error_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificaTokenCsrf();
    $nome = trim($_POST['nome']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];
    $giro = trim($_POST['giro']);
    $email = !empty(trim($_POST['email'])) ? trim($_POST['email']) : null;

    if (empty($nome) || empty($username) || empty($password)) {
        $error_message = "Nome, Username e Password sono obbligatori.";
    } elseif ($password !== $password_confirm) {
        $error_message = "Le password non coincidono.";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM fornitori WHERE username = ? OR (email IS NOT NULL AND email = ?)");
        $stmt->execute([$username, $email]);
        if ($stmt->fetch()) {
            $error_message = "Username o email già esistenti.";
        }
    }

    if (empty($error_message)) {
        try {
            $pdo->beginTransaction();

            $password_hash = password_hash($password, PASSWORD_BCRYPT);
            $sql = "INSERT INTO fornitori (nome, username, password, email, telefono, indirizzo, citta, cap, provincia, nazione, giro) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            $stmt_insert = $pdo->prepare($sql);
            $stmt_insert->execute([$nome, $username, $password_hash, $email, trim($_POST['telefono']), trim($_POST['indirizzo']), trim($_POST['citta']), trim($_POST['cap']), trim($_POST['provincia']), trim($_POST['nazione']), $giro]);
            
            // Registra l'evento nel log
            $log_attore = "Admin: " . ($_SESSION['admin_username'] ?? 'sconosciuto');
            $log_azione = "CREAZIONE TERZISTA";
            $log_dettagli = "Creato nuovo terzista: {$nome} (Username: {$username})";
            $pdo->prepare("INSERT INTO log_attivita (attore, azione, dettagli) VALUES (?, ?, ?)")->execute([$log_attore, $log_azione, $log_dettagli]);

            $pdo->commit();

            $_SESSION['success_message'] = "Terzista '{$nome}' creato con successo!";
            header('Location: gestione_fornitori.php');
            exit();
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error_message = "Errore nella creazione del terzista: " . $e->getMessage();
        }
    }
}
$csrf_token = generaTokenCsrf();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8"><title>Nuovo Terzista</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body { background-color: #f8f9fa; }
        .show-password { display: flex; align-items: center; margin-top: 10px; font-size: 14px; }
        .show-password input { margin-right: 8px; }
    </style>
</head>
<body>
    <div class="container my-4" style="max-width: 900px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="mb-0">Aggiungi Nuovo Terzista</h1>
            <a href="gestione_fornitori.php" class="btn btn-outline-secondary btn-sm">‹ Torna alla Lista</a>
        </div>
        <?php if ($error_message): ?><div class="alert alert-danger"><?php echo $error_message; ?></div><?php endif; ?>
        <form action="nuovo_fornitore.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <div class="card">
                <div class="card-body">
                    <fieldset class="mb-4"><legend class="fs-5 fw-bold border-bottom pb-2 mb-3">Dati Anagrafici e Contatto</legend>
                        <div class="row g-3">
                            <div class="col-md-5"><label class="form-label">Nome / Ragione Sociale *</label><input type="text" class="form-control" name="nome" value="<?php echo htmlspecialchars($_POST['nome'] ?? ''); ?>" required></div>
                            <div class="col-md-2"><label class="form-label">Giro</label><input type="text" class="form-control" name="giro" value="<?php echo htmlspecialchars($_POST['giro'] ?? ''); ?>"></div>
                            <div class="col-md-2"><label class="form-label">Email</label><input type="email" class="form-control" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"></div>
                            <div class="col-md-3"><label class="form-label">Telefono</label><input type="text" class="form-control" name="telefono" value="<?php echo htmlspecialchars($_POST['telefono'] ?? ''); ?>"></div>
                            <div class="col-md-6"><label class="form-label">Indirizzo</label><input type="text" class="form-control" name="indirizzo" value="<?php echo htmlspecialchars($_POST['indirizzo'] ?? ''); ?>"></div>
                            <div class="col-md-2"><label class="form-label">Città</label><input type="text" class="form-control" name="citta" value="<?php echo htmlspecialchars($_POST['citta'] ?? ''); ?>"></div>
                            <div class="col-md-1"><label class="form-label">CAP</label><input type="text" class="form-control" name="cap" value="<?php echo htmlspecialchars($_POST['cap'] ?? ''); ?>"></div>
                            <div class="col-md-1"><label class="form-label">Prov.</label><input type="text" class="form-control" name="provincia" maxlength="2" value="<?php echo htmlspecialchars($_POST['provincia'] ?? ''); ?>"></div>
                            <div class="col-md-2"><label class="form-label">Nazione</label><input type="text" class="form-control" name="nazione" value="<?php echo htmlspecialchars($_POST['nazione'] ?? 'Italia'); ?>"></div>
                        </div>
                    </fieldset>
                    <fieldset><legend class="fs-5 fw-bold border-bottom pb-2 mb-3">Credenziali di Accesso</legend>
                        <div class="row g-3">
                            <div class="col-md-4"><label class="form-label">Username *</label><input type="text" class="form-control" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>" required></div>
                            <div class="col-md-4"><label class="form-label">Password *</label><input type="password" class="form-control password-input" name="password" required></div>
                            <div class="col-md-4"><label class="form-label">Conferma Password *</label><input type="password" class="form-control password-input" name="password_confirm" required></div>
                        </div>
                        <div class="show-password form-check"><input type="checkbox" class="form-check-input" id="togglePassword"><label class="form-check-label" for="togglePassword">Mostra password</label></div>
                    </fieldset>
                </div>
                <div class="card-footer text-end">
                    <a href="gestione_fornitori.php" class="btn btn-secondary">Annulla</a>
                    <button type="submit" class="btn btn-primary">Crea Terzista</button>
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