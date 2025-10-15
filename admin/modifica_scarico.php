<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login_admin.php');
    exit();
}
require_once '../db_conn.php';
require_once '../utils/csrf_helper.php';

$id_scarico = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_scarico <= 0) {
    die("ID destinazione non valido.");
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificaTokenCsrf();
    $nome_scarico = trim($_POST['nome_scarico']);
    $giro = trim($_POST['giro']);
    if (empty($nome_scarico) || empty($giro)) {
        $error_message = "Nome Destinazione e Giro sono campi obbligatori.";
    } else {
        try {
            $stmt_check = $pdo->prepare("SELECT id FROM scarichi WHERE nome_scarico = ? AND id != ?");
            $stmt_check->execute([$nome_scarico, $id_scarico]);
            if ($stmt_check->fetch()) {
                $error_message = "Esiste già un'altra destinazione con questo nome.";
            } else {
                $sql = "UPDATE scarichi SET nome_scarico=?, giro=?, indirizzo=?, citta=?, cap=?, provincia=?, nazione=? WHERE id=?";
                $stmt_update = $pdo->prepare($sql);
                $stmt_update->execute([$nome_scarico, $giro, trim($_POST['indirizzo']), trim($_POST['citta']), trim($_POST['cap']), trim($_POST['provincia']), trim($_POST['nazione']), $id_scarico]);
                $_SESSION['success_message'] = "Destinazione aggiornata con successo!";
                $log_attore = "Admin: " . ($_SESSION['admin_username'] ?? 'sconosciuto');
                $log_azione = "MODIFICA SCARICO";
                $log_dettagli = "Modificata destinazione: {$nome_scarico} (ID: {$id_scarico})";
                $pdo->prepare("INSERT INTO log_attivita (attore, azione, dettagli) VALUES (?, ?, ?)")->execute([$log_attore, $log_azione, $log_dettagli]);
                header('Location: gestione_scarichi.php');
                exit();
            }
        } catch (PDOException $e) {
            $error_message = "Errore durante l'aggiornamento: " . $e->getMessage();
        }
    }
}

try {
    $stmt = $pdo->prepare("SELECT * FROM scarichi WHERE id = ?");
    $stmt->execute([$id_scarico]);
    $scarico = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$scarico) { die("Destinazione non trovata."); }
} catch (PDOException $e) { die("Errore nel recupero dati."); }
$csrf_token = generaTokenCsrf();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifica Destinazione</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
    <style> body { background-color: #f8f9fa; } </style>
</head>
<body>
    <div class="container my-4" style="max-width: 900px;">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1 class="mb-0">Modifica Destinazione</h1>
            <a href="gestione_scarichi.php" class="btn btn-outline-secondary btn-sm">‹ Torna alla Lista</a>
        </div>

        <?php if ($error_message): ?><div class="alert alert-danger"><?php echo $error_message; ?></div><?php endif; ?>

        <form action="modifica_scarico.php?id=<?php echo $id_scarico; ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <div class="card">
                <div class="card-body">
                    <div class="row g-3 mb-3">
                        <div class="col-md-8"><label class="form-label">Nome Destinazione *</label><input type="text" class="form-control" name="nome_scarico" value="<?php echo htmlspecialchars($_POST['nome_scarico'] ?? $scarico['nome_scarico']); ?>" required></div>
                        <div class="col-md-4"><label class="form-label">Giro *</label><input type="text" class="form-control" name="giro" value="<?php echo htmlspecialchars($_POST['giro'] ?? $scarico['giro']); ?>" required></div>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Indirizzo</label><input type="text" class="form-control" name="indirizzo" value="<?php echo htmlspecialchars($_POST['indirizzo'] ?? $scarico['indirizzo']); ?>"></div>
                        <div class="col-md-6"><label class="form-label">Città</label><input type="text" class="form-control" name="citta" value="<?php echo htmlspecialchars($_POST['citta'] ?? $scarico['citta']); ?>"></div>
                        <div class="col-md-3"><label class="form-label">CAP</label><input type="text" class="form-control" name="cap" value="<?php echo htmlspecialchars($_POST['cap'] ?? $scarico['cap']); ?>"></div>
                        <div class="col-md-3"><label class="form-label">Prov.</label><input type="text" class="form-control" name="provincia" maxlength="2" value="<?php echo htmlspecialchars($_POST['provincia'] ?? $scarico['provincia']); ?>"></div>
                        <div class="col-md-6"><label class="form-label">Nazione</label><input type="text" class="form-control" name="nazione" value="<?php echo htmlspecialchars($_POST['nazione'] ?? $scarico['nazione']); ?>"></div>
                    </div>
                </div>
                <div class="card-footer text-end">
                    <a href="gestione_scarichi.php" class="btn btn-secondary">Annulla</a>
                    <button type="submit" class="btn btn-primary">Salva Modifiche</button>
                </div>
            </div>
        </form>
    </div>
</body>
</html>