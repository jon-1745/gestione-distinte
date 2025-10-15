<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login_admin.php');
    exit();
}

require_once '../db_conn.php';
require_once '../utils/csrf_helper.php';

$id_admin = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_admin <= 0) {
    die("ID admin non valido.");
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificaTokenCsrf();
    $nome = trim($_POST['nome']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm']; // Nuovo campo
    $email = !empty(trim($_POST['email'])) ? trim($_POST['email']) : null;

    if (empty($nome) || empty($username)) {
        $error_message = "Nome e Username sono obbligatori.";
    } else {
        // Controlla se le password (se inserite) coincidono
        if (!empty($password) && $password !== $password_confirm) {
            $error_message = "Le password inserite non coincidono.";
        } else {
            // Controlla unicità username/email
            $stmt_check = $pdo->prepare("SELECT id FROM admin WHERE (username = ? OR (email IS NOT NULL AND email = ?)) AND id != ?");
            $stmt_check->execute([$username, $email, $id_admin]);
            if ($stmt_check->fetch()) {
                $error_message = "Username o email già in uso da un altro admin.";
            }
        }
    }

    if (empty($error_message)) {
        try {
            if (!empty($password)) {
                $password_hash = password_hash($password, PASSWORD_BCRYPT);
                $sql = "UPDATE admin SET nome=?, username=?, password=?, email=? WHERE id=?";
                $params = [$nome, $username, $password_hash, $email, $id_admin];
            } else {
                $sql = "UPDATE admin SET nome=?, username=?, email=? WHERE id=?";
                $params = [$nome, $username, $email, $id_admin];
            }
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);

            $_SESSION['success_message'] = "Utente admin '{$nome}' aggiornato con successo!";
            header('Location: gestione_admin.php');
            exit();
        } catch (PDOException $e) {
            $error_message = "Errore durante l'aggiornamento: " . $e->getMessage();
        }
    }
}

// Recupero dati (invariato)
try {
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE id = ?");
    $stmt->execute([$id_admin]);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$admin) { die("Admin non trovato."); }
} catch (PDOException $e) { die("Errore nel recupero dati."); }
$csrf_token = generaTokenCsrf();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8"><title>Modifica Utente Admin</title><link rel="stylesheet" href="../css/_base.css">
    <style>
        body { display: block; background-color: #f8f9fa; } .admin-container { max-width: 900px; margin: 40px auto; padding: 20px 30px; background-color: #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1); border-radius: 8px; }
        .form-fieldset { border: 1px solid #dee2e6; border-radius: 4px; padding: 20px; margin-bottom: 25px; }
        .form-fieldset legend { font-weight: bold; font-size: 1.1em; padding: 0 10px; color: #007bff; }
        .form-row { display: flex; flex-wrap: wrap; gap: 20px; } .form-group { flex: 1 1 auto; display: flex; flex-direction: column; }
        .form-group label { margin-bottom: 5px; font-weight: 500; font-size: 14px; } .form-group input { padding: 8px; border: 1px solid #ced4da; border-radius: 4px; font-size: 15px; }
        .btn { padding: 12px 25px; text-decoration: none; color: white; border-radius: 4px; font-weight: bold; margin-right: 10px; border: none; cursor: pointer; } .btn-primary { background-color: #007bff; } .btn-secondary { background-color: #6c757d; }
        .alert-danger { color: #721c24; background-color: #f8d7da; padding: 10px; margin-bottom: 15px; border-radius: 4px; }
        /* Stile per il checkbox "Mostra password" */
        .show-password { display: flex; align-items: center; margin-top: 10px; font-size: 14px; }
        .show-password input { margin-right: 8px; }
    </style>
</head>
<body>
    <div class="admin-container">
        <h1>Modifica Utente Admin</h1>
        <p><a href="gestione_admin.php">‹ Annulla e torna alla lista</a></p>
        <?php if ($error_message): ?><div class="alert-danger"><?php echo $error_message; ?></div><?php endif; ?>
        <form action="modifica_admin.php?id=<?php echo $id_admin; ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <fieldset class="form-fieldset">
                <legend>Dati Anagrafici</legend>
                <div class="form-row">
                    <div class="form-group"><label for="nome">Nome *</label><input type="text" name="nome" value="<?php echo htmlspecialchars($_POST['nome'] ?? $admin['nome']); ?>" required></div>
                    <div class="form-group"><label for="username">Username *</label><input type="text" name="username" value="<?php echo htmlspecialchars($_POST['username'] ?? $admin['username']); ?>" required></div>
                    <div class="form-group"><label for="email">Email</label><input type="email" name="email" value="<?php echo htmlspecialchars($_POST['email'] ?? $admin['email']); ?>"></div>
                </div>
            </fieldset>

            <fieldset class="form-fieldset">
                <legend>Modifica Password</legend>
                 <div class="form-row">
                    <div class="form-group">
                        <label for="password">Nuova Password</label>
                        <input type="password" id="password" name="password" class="password-input" placeholder="Lascia vuoto per non modificare">
                    </div>
                    <div class="form-group">
                        <label for="password_confirm">Conferma Nuova Password</label>
                        <input type="password" id="password_confirm" name="password_confirm" class="password-input">
                    </div>
                </div>
                <div class="show-password">
                    <input type="checkbox" id="togglePassword">
                    <label for="togglePassword">Mostra password</label>
                </div>
            </fieldset>

            <div style="margin-top: 30px;">
                <button type="submit" class="btn btn-primary">Salva Modifiche</button>
                <a href="gestione_admin.php" class="btn btn-secondary">Annulla</a>
            </div>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const togglePassword = document.getElementById('togglePassword');
            const passwordFields = document.querySelectorAll('.password-input');

            togglePassword.addEventListener('change', function() {
                // Cambia il tipo di input da 'password' a 'text' o viceversa
                const type = this.checked ? 'text' : 'password';
                passwordFields.forEach(field => field.type = type);
            });
        });
    </script>
</body>
</html>