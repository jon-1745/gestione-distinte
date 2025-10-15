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
    $email = !empty(trim($_POST['email'])) ? trim($_POST['email']) : null;

    if (empty($nome) || empty($username) || empty($password)) {
        $error_message = "Nome, Username e Password sono obbligatori.";
    } elseif ($password !== $password_confirm) {
        $error_message = "Le password non coincidono.";
    } else {
        try {
            $stmt_check = $pdo->prepare("SELECT id FROM admin WHERE username = ? OR (email IS NOT NULL AND email = ?)");
            $stmt_check->execute([$username, $email]);
            if ($stmt_check->fetch()) {
                $error_message = "Username o email già in uso.";
            } else {
                $password_hash = password_hash($password, PASSWORD_BCRYPT);
                $sql = "INSERT INTO admin (nome, username, password, email) VALUES (?, ?, ?, ?)";
                $stmt_insert = $pdo->prepare($sql);
                $stmt_insert->execute([$nome, $username, $password_hash, $email]);
                $_SESSION['success_message'] = "Utente admin '{$nome}' creato con successo!";
                header('Location: gestione_admin.php');
                exit();
            }
        } catch (PDOException $e) { $error_message = "Errore durante la creazione dell'utente."; }
    }
}
$csrf_token = generaTokenCsrf();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8"><title>Nuovo Utente Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
    <style> 
        body { background-color: #f8f9fa; }
        .show-password { display: flex; align-items: center; margin-top: 10px; font-size: 14px; }
        .show-password input { margin-right: 8px; }
    </style>
</head>
<body>
    <div class="container my-4" style="max-width: 600px;">
        <h1 class="mb-3">Aggiungi Nuovo Admin</h1>
        <p><a href="gestione_admin.php" class="btn btn-outline-secondary btn-sm">‹ Annulla e torna alla lista</a></p>
        <?php if ($error_message): ?><div class="alert alert-danger"><?php echo $error_message; ?></div><?php endif; ?>
        <form action="nuovo_admin.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <div class="card">
                <div class="card-body">
                    <div class="mb-3"><label class="form-label">Nome *</label><input type="text" class="form-control" name="nome" required></div>
                    <div class="mb-3"><label class="form-label">Username *</label><input type="text" class="form-control" name="username" required></div>
                    <div class="mb-3"><label class="form-label">Email</label><input type="email" class="form-control" name="email"></div>
                    <hr>
                    <div class="mb-3"><label class="form-label">Password *</label><input type="password" class="form-control password-input" name="password" required></div>
                    <div class="mb-3"><label class="form-label">Conferma Password *</label><input type="password" class="form-control password-input" name="password_confirm" required></div>
                    <div class="form-check show-password">
                        <input class="form-check-input" type="checkbox" id="togglePassword">
                        <label class="form-check-label" for="togglePassword">Mostra password</label>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-primary">Crea Admin</button>
                </div>
            </div>
        </form>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const togglePassword = document.getElementById('togglePassword');
            const passwordFields = document.querySelectorAll('.password-input');
            togglePassword.addEventListener('change', function() {
                const type = this.checked ? 'text' : 'password';
                passwordFields.forEach(field => field.type = type);
            });
        });
    </script>
</body>
</html>