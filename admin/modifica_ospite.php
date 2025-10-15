<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login_admin.php'); exit(); }
require_once '../db_conn.php';
require_once '../utils/csrf_helper.php';

$id_ospite = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_ospite <= 0) {
    die("ID ospite non valido.");
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificaTokenCsrf();
    $nome = trim($_POST['nome']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];

    if (empty($nome) || empty($username)) {
        $error_message = "Nome e Username sono obbligatori.";
    } elseif (!empty($password) && $password !== $password_confirm) {
        $error_message = "Le password non coincidono.";
    } else {
        $stmt_check = $pdo->prepare("SELECT id FROM ospiti WHERE username = ? AND id != ?");
        $stmt_check->execute([$username, $id_ospite]);
        if ($stmt_check->fetch()) {
            $error_message = "Username già in uso da un altro ospite.";
        }
    }

    if (empty($error_message)) {
        try {
            if (!empty($password)) {
                $password_hash = password_hash($password, PASSWORD_BCRYPT);
                $sql = "UPDATE ospiti SET nome=?, username=?, password=? WHERE id=?";
                $params = [$nome, $username, $password_hash, $id_ospite];
            } else {
                $sql = "UPDATE ospiti SET nome=?, username=? WHERE id=?";
                $params = [$nome, $username, $id_ospite];
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $_SESSION['success_message'] = "Utente ospite '{$nome}' aggiornato con successo!";
            header('Location: gestione_ospiti.php');
            exit();
        } catch (PDOException $e) {
            $error_message = "Errore durante l'aggiornamento.";
        }
    }
}

try {
    $stmt = $pdo->prepare("SELECT * FROM ospiti WHERE id = ?");
    $stmt->execute([$id_ospite]);
    $ospite = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$ospite) { die("Ospite non trovato."); }
} catch (PDOException $e) { die("Errore nel recupero dati."); }
$csrf_token = generaTokenCsrf();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8"><title>Modifica Ospite</title>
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
        <h1 class="mb-3">Modifica Ospite</h1>
        <p><a href="gestione_ospiti.php" class="btn btn-outline-secondary btn-sm">‹ Annulla e torna alla lista</a></p>
        <?php if ($error_message): ?><div class="alert alert-danger"><?php echo $error_message; ?></div><?php endif; ?>
        <form action="modifica_ospite.php?id=<?php echo $id_ospite; ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <div class="card">
                <div class="card-body">
                    <div class="mb-3"><label class="form-label">Nome *</label><input type="text" class="form-control" name="nome" value="<?php echo htmlspecialchars($ospite['nome']); ?>" required></div>
                    <div class="mb-3"><label class="form-label">Username *</label><input type="text" class="form-control" name="username" value="<?php echo htmlspecialchars($ospite['username']); ?>" required></div>
                    <hr>
                    <p class="text-muted small">Compila i campi seguenti solo se vuoi modificare la password.</p>
                    <div class="mb-3"><label class="form-label">Nuova Password</label><input type="password" class="form-control password-input" name="password" placeholder="Lascia vuoto per non modificare"></div>
                    <div class="mb-3"><label class="form-label">Conferma Nuova Password</label><input type="password" class="form-control password-input" name="password_confirm"></div>
                    <div class="form-check show-password">
                        <input class="form-check-input" type="checkbox" id="togglePassword">
                        <label class="form-check-label" for="togglePassword">Mostra password</label>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-primary">Salva Modifiche</button>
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