<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login_admin.php'); exit(); }
require_once '../db_conn.php';
require_once '../utils/csrf_helper.php';

$error_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificaTokenCsrf();
    $nome_scarico = trim($_POST['nome_scarico']);
    $giro = trim($_POST['giro']);
    if (empty($nome_scarico) || empty($giro)) {
        $error_message = "Nome Destinazione e Giro sono campi obbligatori.";
    } else {
        try {
            $stmt_check = $pdo->prepare("SELECT id FROM scarichi WHERE nome_scarico = ?");
            $stmt_check->execute([$nome_scarico]);
            if ($stmt_check->fetch()) {
                $error_message = "Esiste già una destinazione con questo nome.";
            } else {
                $sql = "INSERT INTO scarichi (nome_scarico, giro, indirizzo, citta, cap, provincia, nazione) VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt_insert = $pdo->prepare($sql);
                $stmt_insert->execute([$nome_scarico, $giro, trim($_POST['indirizzo']), trim($_POST['citta']), trim($_POST['cap']), trim($_POST['provincia']), trim($_POST['nazione'])]);
                $_SESSION['success_message'] = "Destinazione '{$nome_scarico}' creata con successo!";
                header('Location: gestione_scarichi.php');
                exit();
            }
        } catch (PDOException $e) {
            $error_message = "Errore durante l'inserimento: " . $e->getMessage();
        }
    }
}
$csrf_token = generaTokenCsrf();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8"><title>Nuova Destinazione</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
    <style> body { background-color: #f8f9fa; } </style>
</head>
<body>
    <div class="container my-4" style="max-width: 900px;">
        <h1 class="mb-3">Aggiungi Nuova Destinazione</h1>
        <p><a href="gestione_scarichi.php" class="btn btn-outline-secondary btn-sm">‹ Annulla e torna alla lista</a></p>
        <?php if ($error_message): ?><div class="alert alert-danger"><?php echo $error_message; ?></div><?php endif; ?>
        <form action="nuovo_scarico.php" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <div class="card">
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Nome Destinazione *</label><input type="text" class="form-control" name="nome_scarico" required></div>
                        <div class="col-md-2"><label class="form-label">Giro *</label><input type="text" class="form-control" name="giro" required></div>
                        <div class="col-md-4"><label class="form-label">Indirizzo</label><input type="text" class="form-control" name="indirizzo"></div>
                        <div class="col-md-5"><label class="form-label">Città</label><input type="text" class="form-control" name="citta"></div>
                        <div class="col-md-2"><label class="form-label">CAP</label><input type="text" class="form-control" name="cap"></div>
                        <div class="col-md-2"><label class="form-label">Prov.</label><input type="text" class="form-control" name="provincia" maxlength="2"></div>
                        <div class="col-md-3"><label class="form-label">Nazione</label><input type="text" class="form-control" name="nazione" value="Italia"></div>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <a href="gestione_scarichi.php" class="btn btn-secondary">Annulla</a>
                    <button type="submit" name="add_scarico" class="btn btn-primary">Crea Destinazione</button>
                </div>
            </div>
        </form>
    </div>
</body>
</html>