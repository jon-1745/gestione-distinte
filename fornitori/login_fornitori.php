<?php
session_start();
if (isset($_SESSION['fornitore_id'])) { header('Location: dashboard_fornitori.php'); exit(); }
require_once '../utils/csrf_helper.php';
require_once '../db_conn.php';
$error_message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    verificaTokenCsrf();
    try {
        $sql = "SELECT id, username, password, nome FROM fornitori WHERE username = ?";
        $stmt = $pdo->prepare($sql); $stmt->execute([$_POST['username']]);
        $fornitore = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($fornitore && password_verify($_POST['password'], $fornitore['password'])) {
            session_regenerate_id(true);
            $_SESSION['fornitore_id'] = $fornitore['id'];
            $_SESSION['fornitore_username'] = $fornitore['username'];
            $_SESSION['fornitore_nome'] = $fornitore['nome'];
            header("Location: dashboard_fornitori.php");
            exit();
        } else { $error_message = "Username o password non corretti. Riprova."; }
    } catch (PDOException $e) { $error_message = "Errore del sistema. Riprova più tardi."; }
}
$csrf_token = generaTokenCsrf();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8"><title>Accesso Terzisti</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
    <style>body { display: flex; align-items: center; justify-content: center; min-height: 100vh; background-color: #f8f9fa; } .login-container { max-width: 400px; width: 100%; } .login-logo { max-width: 200px; margin-bottom: 1.5rem; }</style>
</head>
<body>
    <div class="login-container text-center">
        <img src="../img/logo.png" alt="Logo Azienda" class="login-logo">
        <div class="card p-4 shadow-sm">
            <h2 class="h4 mb-4">Accesso Terzisti</h2>
            <?php if (!empty($error_message)): ?><div class="alert alert-danger"><?php echo $error_message; ?></div><?php endif; ?>
            <form action="login_fornitori.php" method="POST">
                <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                <div class="form-floating mb-3"><input type="text" class="form-control" id="username" name="username" placeholder="Username" required><label for="username">Username</label></div>
                <div class="form-floating mb-3"><input type="password" class="form-control" id="password" name="password" placeholder="Password" required><label for="password">Password</label></div>
                <div class="d-grid"><button type="submit" class="btn btn-primary">Accedi</button></div>
            </form>
            <hr class="my-3">
            <a href="../index.php" class="btn btn-outline-secondary btn-sm">‹ Torna al portale</a>
        </div>
    </div>
</body>
</html>