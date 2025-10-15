<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login_admin.php');
    exit();
}

require_once '../db_conn.php';

$feedback = null;

function processUploadedCsv($file_key, $expected_columns, $pdo, $insert_function) {
    if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] === UPLOAD_ERR_OK) {
        $file_tmp_path = $_FILES[$file_key]['tmp_name'];
        $row_count = 0; $imported_count = 0; $errors = [];
        
        $file_handle = fopen($file_tmp_path, 'r');
        if ($file_handle === false) { return ['success' => false, 'message' => 'Impossibile aprire il file caricato.']; }
        
        $header = fgetcsv($file_handle, 1000, ';');
        if (count($header) < $expected_columns) {
            fclose($file_handle);
            return ['success' => false, 'message' => "Formato file non corretto. Il file deve avere almeno {$expected_columns} colonne."];
        }

        $pdo->beginTransaction();
        try {
            while (($data = fgetcsv($file_handle, 1000, ';')) !== false) {
                $row_count++;
                $row_data = array_map('trim', $data);
                $result = $insert_function($pdo, $row_data);
                if ($result === true) {
                    $imported_count++;
                } else {
                    $errors[] = "Riga " . ($row_count + 1) . ": " . $result;
                }
            }
            if (!empty($errors)) {
                throw new Exception("Sono stati trovati errori nel file. Nessun dato è stato importato.");
            }
            $pdo->commit();
            return ['success' => true, 'message' => "Importazione completata!<br>Righe lette: {$row_count}<br>Record importati: {$imported_count}"];
        } catch (Exception $e) {
            $pdo->rollBack();
            $error_details = !empty($errors) ? "<br><br><strong>Dettagli:</strong><br>" . implode("<br>", $errors) : '';
            return ['success' => false, 'message' => $e->getMessage() . $error_details];
        } finally {
            fclose($file_handle);
        }
    }
    return null;
}

function insertFornitore($pdo, $row) {
    if (count($row) < 4 || empty($row[0]) || empty($row[1]) || empty($row[2]) || empty($row[3])) {
        return "Campi obbligatori (nome, username, password, giro) mancanti.";
    }
    list($nome, $username, $password, $giro, $email, $telefono, $indirizzo, $citta, $cap, $provincia, $nazione) = array_pad($row, 11, null);
    $email = !empty($email) ? $email : null;

    $stmt_check = $pdo->prepare("SELECT id FROM fornitori WHERE username = ? OR (email IS NOT NULL AND email = ?)");
    $stmt_check->execute([$username, $email]);
    if ($stmt_check->fetch()) { return "Username o email ('{$username}' / '{$email}') già esistente."; }

    $password_hash = password_hash($password, PASSWORD_BCRYPT);
    $sql = "INSERT INTO fornitori (nome, username, password, giro, email, telefono, indirizzo, citta, cap, provincia, nazione) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt_insert = $pdo->prepare($sql);
    $stmt_insert->execute([$nome, $username, $password_hash, $giro, $email, $telefono, $indirizzo, $citta, $cap, $provincia, $nazione]);
    return true;
}

function insertScarico($pdo, $row) {
    if (count($row) < 2 || empty($row[0]) || empty($row[1])) { return "Campi obbligatori (nome_scarico, giro) mancanti."; }
    list($nome_scarico, $giro, $indirizzo, $citta, $cap, $provincia, $nazione) = array_pad($row, 7, null);
    $stmt_check = $pdo->prepare("SELECT id FROM scarichi WHERE nome_scarico = ?");
    $stmt_check->execute([$nome_scarico]);
    if ($stmt_check->fetch()) { return "Nome destinazione ('{$nome_scarico}') già esistente."; }
    $sql = "INSERT INTO scarichi (nome_scarico, giro, indirizzo, citta, cap, provincia, nazione) VALUES (?, ?, ?, ?, ?, ?, ?)";
    $stmt_insert = $pdo->prepare($sql);
    $stmt_insert->execute([$nome_scarico, $giro, $indirizzo, $citta, $cap, $provincia, $nazione]);
    return true;
}

if (isset($_FILES['csv_fornitori'])) {
    $feedback = processUploadedCsv('csv_fornitori', 11, $pdo, 'insertFornitore');
}
if (isset($_FILES['csv_scarichi'])) {
    $feedback = processUploadedCsv('csv_scarichi', 7, $pdo, 'insertScarico');
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8"><title>Importa Dati</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
    <style> body { background-color: #f8f9fa; } .format-instructions { font-size: 0.9em; color: #6c757d; } .format-instructions code { background-color: #e9ecef; padding: 2px 5px; border-radius: 4px; color: #c7254e; } </style>
</head>
<body>
    <div class="container my-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1>Importa Dati da File CSV</h1>
            <a href="dashboard_admin.php" class="btn btn-outline-secondary btn-sm">‹ Torna alla Dashboard</a>
        </div>
        <?php if ($feedback): ?>
            <div class="alert <?php echo $feedback['success'] ? 'alert-success' : 'alert-danger'; ?>"><?php echo nl2br($feedback['message']); ?></div>
        <?php endif; ?>

        <div class="card mb-4">
            <div class="card-header"><h3>Importa Terzisti</h3></div>
            <div class="card-body">
                <p class="format-instructions">
                    Carica un file CSV (separatore <code>;</code>, codifica UTF-8). La prima riga di intestazione verrà ignorata.<br>
                    Colonne richieste in questo ordine: <code>nome;username;password;giro;email;telefono;indirizzo;citta;cap;provincia;nazione</code>
                </p><hr>
                <form action="importa_dati.php" method="POST" enctype="multipart/form-data">
                    <div class="mb-3"><label for="csv_fornitori" class="form-label">Seleziona file CSV Terzisti</label><input class="form-control" type="file" id="csv_fornitori" name="csv_fornitori" accept=".csv" required></div>
                    <button type="submit" class="btn btn-primary">Importa Terzisti</button>
                </form>
            </div>
        </div>
        <div class="card">
            <div class="card-header"><h3>Importa Scarichi (Destinazioni)</h3></div>
            <div class="card-body">
                 <p class="format-instructions">
                    Colonne richieste: <code>nome_scarico;giro;indirizzo;citta;cap;provincia;nazione</code>
                </p><hr>
                <form action="importa_dati.php" method="POST" enctype="multipart/form-data">
                    <div class="mb-3"><label for="csv_scarichi" class="form-label">Seleziona file CSV Scarichi</label><input class="form-control" type="file" id="csv_scarichi" name="csv_scarichi" accept=".csv" required></div>
                    <button type="submit" class="btn btn-primary">Importa Scarichi</button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>