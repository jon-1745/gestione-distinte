<?php
session_start();
require_once 'db_conn.php';

// Controlla se ci sono già admin. Se sì, blocca l'accesso a questa pagina.
try {
    $stmt = $pdo->query("SELECT COUNT(*) FROM admin");
    if ($stmt->fetchColumn() > 0) {
        die("Installazione già completata. Questa pagina non è più accessibile per motivi di sicurezza.");
    }
} catch (PDOException $e) {
    die("Errore: Impossibile connettersi al database o la tabella 'admin' non esiste. Esegui prima lo script schema_sqlsrv.sql.");
}

$error_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Logica per creare il primo admin (simile a nuovo_admin.php)
    $nome = trim($_POST['nome']);
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $password_confirm = $_POST['password_confirm'];
    $email = trim($_POST['email']);
    
    if (empty($nome) || empty($username) || empty($password)) {
        $error_message = "Tutti i campi con * sono obbligatori.";
    } elseif ($password !== $password_confirm) {
        $error_message = "Le password non coincidono.";
    } else {
        try {
            $password_hash = password_hash($password, PASSWORD_BCRYPT);
            $sql = "INSERT INTO admin (nome, username, password, email) VALUES (?, ?, ?, ?)";
            $stmt_insert = $pdo->prepare($sql);
            $stmt_insert->execute([$nome, $username, $password_hash, $email]);
            
            // Reindirizza al login dell'admin
            header('Location: admin/login_admin.php');
            exit();
        } catch (PDOException $e) {
            $error_message = "Errore durante la creazione dell'utente: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8"><title>Installazione Gestionale</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style> body { background-color: #f8f9fa; } </style>
</head>
<body>
    <div class="container my-5" style="max-width: 600px;">
        <div class="text-center mb-4"><img src="img/logo.png" alt="Logo" style="max-width: 200px;"></div>
        <div class="card">
            <div class="card-header"><h3>Installazione - Creazione Primo Admin</h3></div>
            <div class="card-body">
                <p>Benvenuto! Per iniziare, crea il primo account amministratore del sistema.</p>
                <?php if ($error_message): ?><div class="alert alert-danger"><?php echo $error_message; ?></div><?php endif; ?>
                <form action="install.php" method="POST">
                    <div class="mb-3"><label class="form-label">Nome *</label><input type="text" class="form-control" name="nome" required></div>
                    <div class="mb-3"><label class="form-label">Username *</label><input type="text" class="form-control" name="username" required></div>
                    <div class="mb-3"><label class="form-label">Email *</label><input type="email" class="form-control" name="email" required></div>
                    <hr>
                    <div class="mb-3"><label class="form-label">Password *</label><input type="password" class="form-control" name="password" required></div>
                    <div class="mb-3"><label class="form-label">Conferma Password *</label><input type="password" class="form-control" name="password_confirm" required></div>
                    <div class="d-grid"><button type="submit" class="btn btn-primary">Crea Admin e Inizia</button></div>
                </form>
            </div>
        </div>
    </div>
</body>
</html>