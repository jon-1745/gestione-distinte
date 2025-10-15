<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login_admin.php'); exit(); }
require_once '../db_conn.php';
require_once '../utils/csrf_helper.php';
$id_distinta = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id_distinta <= 0) { die("ID distinta non valido."); }
$error_message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verificaTokenCsrf();
    $data_carico = $_POST['data_carico']; $id_scarico = $_POST['id_scarico']; $riferimenti = trim($_POST['riferimenti']); $peso = $_POST['peso']; $volume = !empty($_POST['volume']) ? $_POST['volume'] : null; $targa = !empty($_POST['targa']) ? trim($_POST['targa']) : null; $pallet = !empty($_POST['pallet']) ? $_POST['pallet'] : 0; $cartoni = !empty($_POST['cartoni']) ? $_POST['cartoni'] : 0; $buste = !empty($_POST['buste']) ? $_POST['buste'] : 0; $carrelli = !empty($_POST['carrelli']) ? $_POST['carrelli'] : 0; $rotoli = !empty($_POST['rotoli']) ? $_POST['rotoli'] : 0;
    if (($pallet + $cartoni + $buste + $carrelli + $rotoli) <= 0) { $error_message = "Errore: È necessario specificare la quantità di almeno un tipo di collo."; }
    if (empty($error_message)) {
        $pdo->beginTransaction();
        try {
            $sql_update_distinta = "UPDATE distinte SET data_carico = ?, id_scarico = ?, riferimenti = ?, peso = ?, volume = ?, targa = ?, pallet = ?, cartoni = ?, buste = ?, carrelli = ?, rotoli = ? WHERE id = ?";
            $stmt_update = $pdo->prepare($sql_update_distinta);
            $stmt_update->execute([$data_carico, $id_scarico, $riferimenti, $peso, $volume, $targa, $pallet, $cartoni, $buste, $carrelli, $rotoli, $id_distinta]);
            $stmt_delete_colli = $pdo->prepare("DELETE FROM colli WHERE id_distinta = ?");
            $stmt_delete_colli->execute([$id_distinta]);
            $id_fornitore = $pdo->query("SELECT id_fornitore FROM distinte WHERE id = $id_distinta")->fetchColumn();
            $tipi_collo = ['PLT' => $pallet, 'CRT' => $cartoni, 'BUST' => $buste, 'CARR' => $carrelli, 'ROT' => $rotoli];
            $collo_progressivo_totale = 1;
            $sql_collo = "INSERT INTO colli (id_distinta, id_fornitore, id_scarico, barcode, tipo) VALUES (?, ?, ?, ?, ?)";
            $stmt_collo = $pdo->prepare($sql_collo);
            foreach ($tipi_collo as $tipo => $quantita) {
                for ($i = 0; $i < $quantita; $i++) {
                    $barcode = str_pad($id_fornitore, 4, '0', STR_PAD_LEFT) . str_pad($id_distinta, 6, '0', STR_PAD_LEFT) . str_pad($id_scarico, 3, '0', STR_PAD_LEFT) . str_pad($collo_progressivo_totale, 3, '0', STR_PAD_LEFT);
                    $stmt_collo->execute([$id_distinta, $id_fornitore, $id_scarico, $barcode, $tipo]);
                    $collo_progressivo_totale++;
                }
            }
            $pdo->commit();
            $_SESSION['success_message'] = "Distinta ID #{$id_distinta} aggiornata con successo.";
            $log_attore = "Admin: " . ($_SESSION['admin_username'] ?? 'sconosciuto');
            $log_azione = "MODIFICA DISTINTA";
            $log_dettagli = "Modificata distinta ID #{$id_distinta} (Rif: {$riferimenti})";
            $pdo->prepare("INSERT INTO log_attivita (attore, azione, dettagli) VALUES (?, ?, ?)")->execute([$log_attore, $log_azione, $log_dettagli]);
            header('Location: visualizza_distinte.php');
            exit();
        } catch (Exception $e) { $pdo->rollBack(); $error_message = "Errore durante l'aggiornamento: " . $e->getMessage(); }
    }
}
try {
    $stmt_distinta = $pdo->prepare("SELECT * FROM distinte WHERE id = ?");
    $stmt_distinta->execute([$id_distinta]);
    $distinta = $stmt_distinta->fetch(PDO::FETCH_ASSOC);
    if (!$distinta) { die("Distinta non trovata."); }
    $stmt_scarichi = $pdo->query("SELECT id, nome_scarico FROM scarichi ORDER BY nome_scarico");
    $tutti_gli_scarichi = $stmt_scarichi->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { die("Errore nel recupero dei dati: " . $e->getMessage()); }
$csrf_token = generaTokenCsrf();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifica Distinta</title>
    <link rel="stylesheet" href="../css/_base.css">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
    <style>
        body { display: block; background-color: #f8f9fa; }
        .admin-container { max-width: 900px; margin: 40px auto; padding: 20px 30px; background-color: #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1); border-radius: 8px; }
        .form-fieldset { border: 1px solid #dee2e6; border-radius: 4px; padding: 20px; margin-bottom: 25px; }
        .form-fieldset legend { font-weight: bold; font-size: 1.1em; padding: 0 10px; color: #007bff; }
        .form-row { display: flex; flex-wrap: wrap; gap: 20px; }
        .form-group { flex: 1 1 auto; display: flex; flex-direction: column; }
        .form-group label { margin-bottom: 5px; font-weight: 500; font-size: 14px; }
        .form-group input, .form-group select { padding: 8px; border: 1px solid #ced4da; border-radius: 4px; font-size: 15px; }
        .form-group.grow-2 { flex-grow: 2; }
        .form-group.fixed-small { flex-basis: 100px; flex-grow: 0; }
        .action-buttons { margin-top: 20px; }
        .btn { padding: 12px 25px; text-decoration: none; color: white; border-radius: 4px; font-weight: bold; margin-right: 10px; border: none; cursor: pointer; font-size: 16px; }
        .btn-primary { background-color: #007bff; }
        .btn-secondary { background-color: #6c757d; }
        .alert-danger { color: #721c24; background-color: #f8d7da; padding: 10px; margin-bottom: 15px; border-radius: 4px; }
    </style>
</head>
<body>
    <div class="admin-container">
        <h1>Modifica Distinta ID #<?php echo $distinta['id']; ?></h1>
        <p><a href="visualizza_distinte.php">‹ Annulla e torna alla lista</a></p>

        <?php if ($error_message): ?>
            <div class="alert-danger"><?php echo $error_message; ?></div>
        <?php endif; ?>

        <form action="modifica_distinta.php?id=<?php echo $distinta['id']; ?>" method="POST">
            <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
            <fieldset class="form-fieldset">
                <legend>Dettagli Spedizione</legend>
                <div class="form-row">
                    <div class="form-group">
                        <label for="data_carico">Data Carico</label>
                        <input type="date" id="data_carico" name="data_carico" value="<?php echo htmlspecialchars($_POST['data_carico'] ?? $distinta['data_carico']); ?>" required>
                    </div>
                    <div class="form-group grow-2">
                        <label for="id_scarico">Scarico (Destinazione)</label>
                        <select id="id_scarico" name="id_scarico" required>
                            <?php foreach ($tutti_gli_scarichi as $scarico): ?>
                                <option value="<?php echo $scarico['id']; ?>" <?php if ($scarico['id'] == ($_POST['id_scarico'] ?? $distinta['id_scarico'])) echo 'selected'; ?>>
                                    <?php echo htmlspecialchars($scarico['nome_scarico']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </fieldset>

            <fieldset class="form-fieldset">
                <legend>Quantità Merce</legend>
                <div class="form-row">
                    <div class="form-group fixed-small"><label for="pallet">Pallet</label><input type="number" name="pallet" min="0" value="<?php echo htmlspecialchars($_POST['pallet'] ?? $distinta['pallet']); ?>"></div>
                    <div class="form-group fixed-small"><label for="cartoni">Cartoni</label><input type="number" name="cartoni" min="0" value="<?php echo htmlspecialchars($_POST['cartoni'] ?? $distinta['cartoni']); ?>"></div>
                    <div class="form-group fixed-small"><label for="buste">Buste</label><input type="number" name="buste" min="0" value="<?php echo htmlspecialchars($_POST['buste'] ?? $distinta['buste']); ?>"></div>
                    <div class="form-group fixed-small"><label for="carrelli">Carrelli</label><input type="number" name="carrelli" min="0" value="<?php echo htmlspecialchars($_POST['carrelli'] ?? $distinta['carrelli']); ?>"></div>
                    <div class="form-group fixed-small"><label for="rotoli">Rotoli</label><input type="number" name="rotoli" min="0" value="<?php echo htmlspecialchars($_POST['rotoli'] ?? $distinta['rotoli']); ?>"></div>
                </div>
            </fieldset>

            <fieldset class="form-fieldset">
                <legend>Pesi e Riferimenti</legend>
                 <div class="form-row">
                    <div class="form-group"><label for="volume">Volume (m³)</label><input type="number" name="volume" step="0.01" min="0" value="<?php echo htmlspecialchars($_POST['volume'] ?? $distinta['volume']); ?>"></div>
                    <div class="form-group"><label for="peso">Peso (Kg)</label><input type="number" name="peso" step="0.01" min="0" value="<?php echo htmlspecialchars($_POST['peso'] ?? $distinta['peso']); ?>" required></div>
                    <div class="form-group grow-2"><label for="riferimenti">Riferimenti (DDT)</label><input type="text" name="riferimenti" value="<?php echo htmlspecialchars($_POST['riferimenti'] ?? $distinta['riferimenti']); ?>" required></div>
                    <div class="form-group"><label for="targa">Targa</label><input type="text" name="targa" value="<?php echo htmlspecialchars($_POST['targa'] ?? $distinta['targa']); ?>"></div>
                </div>
            </fieldset>

            <div class="action-buttons">
                 <button type="submit" class="btn btn-primary">Salva Modifiche</button>
                 <a href="visualizza_distinte.php" class="btn btn-secondary">Annulla</a>
            </div>
        </form>
    </div>
</body>
</html>