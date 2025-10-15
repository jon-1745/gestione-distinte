<?php
// Avvia la sessione per mantenere lo stato di login.
session_start();
// Se l'utente non è loggato come fornitore, lo reindirizza alla pagina di login.
if (!isset($_SESSION['fornitore_id'])) { 
    header('Location: login_fornitori.php'); 
    exit(); 
}

// Include i file necessari per la connessione al database, la sicurezza e l'invio email.
require_once '../db_conn.php';
require_once '../utils/csrf_helper.php';
require_once '../utils/email_sender.php'; 

// Prepara le variabili di sessione e i messaggi per la pagina.
$id_fornitore_loggato = $_SESSION['fornitore_id'];
$nome_fornitore_loggato = $_SESSION['fornitore_nome'];
$success_message = '';
$error_message = '';
$distinte_da_mostrare = [];

// Controlla se il modulo è stato inviato (metodo POST e presenza dell'array 'distinte').
if ($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['distinte'])) {
    // Verifica il token CSRF per prevenire attacchi.
    verificaTokenCsrf();

    $distinte_da_mostrare = $_POST['distinte'];
    $file_caricati = $_FILES['distinte'] ?? [];
    $righe_inserite = 0; 
    $colli_inseriti = 0;
    
    // Avvia una transazione: o tutte le operazioni vanno a buon fine, o nessuna.
    $pdo->beginTransaction();
    try {
        // Prepara le query SQL una sola volta per efficienza.
        $sql_distinta = "INSERT INTO distinte (id_fornitore, id_scarico, data_carico, riferimenti, peso, volume, targa, pallet, cartoni, buste, carrelli, rotoli, note) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt_distinta = $pdo->prepare($sql_distinta);
        $sql_collo = "INSERT INTO colli (id_distinta, id_fornitore, id_scarico, barcode, tipo) VALUES (?, ?, ?, ?, ?)";
        $stmt_collo = $pdo->prepare($sql_collo);
        
        // Definisce i limiti di data validi.
        $limite_passato_str = (new DateTime())->modify('-30 days')->format('Y-m-d');
        $limite_futuro_str = (new DateTime())->modify('+30 days')->format('Y-m-d');

        // Cicla su ogni riga inviata dal modulo.
        foreach ($distinte_da_mostrare as $index => $data) {
            $riga_numero = $index + 1;
            
            // --- VALIDAZIONI SERVER-SIDE ---
            // Controlla la validità della data.
            $data_carico = $data['data_carico'];
            if ($data_carico < $limite_passato_str || $data_carico > $limite_futuro_str) { throw new Exception("Errore riga $riga_numero: La data di carico non è valida (max +/- 30 giorni)."); }
            // Controlla i limiti numerici.
            if (($data['pallet']??0)>99||($data['cartoni']??0)>99||($data['buste']??0)>99||($data['carrelli']??0)>99||($data['rotoli']??0)>99) { throw new Exception("Errore riga $riga_numero: La quantità per ogni tipo di collo non può superare 99."); }
            if (($data['peso'] ?? 0) > 999) { throw new Exception("Errore riga $riga_numero: Il peso non può superare 999 Kg."); }
            if (($data['volume'] ?? 0) > 99) { throw new Exception("Errore riga $riga_numero: Il volume non può superare 99 m³."); }
            // Controlla che non ci siano caratteri non validi nei campi di testo.
            $pattern = '/^[a-zA-Z0-9\s.,\-\/()_]+$/u';
            if (!empty($data['riferimenti']) && !preg_match($pattern, $data['riferimenti'])) { throw new Exception("Errore riga $riga_numero: Il campo 'Riferimenti' contiene caratteri non validi."); }
            if (!empty($data['note']) && !preg_match($pattern, $data['note'])) { throw new Exception("Errore riga $riga_numero: Il campo 'Note' contiene caratteri non validi."); }
            
            // Controlla che ci sia almeno un collo e che i campi obbligatori siano compilati.
            $tipi_collo = ['PLT' => !empty($data['pallet'])?(int)$data['pallet']:0, 'CRT' => !empty($data['cartoni'])?(int)$data['cartoni']:0, 'BUST' => !empty($data['buste'])?(int)$data['buste']:0, 'CARR' => !empty($data['carrelli'])?(int)$data['carrelli']:0, 'ROT' => !empty($data['rotoli'])?(int)$data['rotoli']:0];
            if (array_sum($tipi_collo) <= 0) { throw new Exception("Errore riga $riga_numero: Specificare la quantità di almeno un collo."); }
            if (empty($data['id_scarico']) || empty($data_carico) || empty($data['peso']) || empty(trim($data['riferimenti']))) { throw new Exception("Errore riga $riga_numero: Compilare tutti i campi obbligatori (*)."); }
            
            // Inserisce la nuova distinta nel database.
            $note = trim($data['note'] ?? null);
            $stmt_distinta->execute([$id_fornitore_loggato, $data['id_scarico'], $data_carico, trim($data['riferimenti']), $data['peso'], !empty($data['volume'])?$data['volume']:null, !empty($data['targa'])?trim($data['targa']):null, $tipi_collo['PLT'], $tipi_collo['CRT'], $tipi_collo['BUST'], $tipi_collo['CARR'], $tipi_collo['ROT'], $note]);
            $nuova_distinta_id = $pdo->lastInsertId();

            // Gestisce l'eventuale file allegato.
            if (isset($file_caricati['error'][$index]['allegato']) && $file_caricati['error'][$index]['allegato'] === UPLOAD_ERR_OK) {
                $file_tmp_path = $file_caricati['tmp_name'][$index]['allegato'];
                $file_name = basename($file_caricati['name'][$index]['allegato']);
                $file_size = $file_caricati['size'][$index]['allegato'];
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

                if ($file_size > 5000000) { throw new Exception("Errore riga $riga_numero: Il file allegato è troppo grande (max 5 MB)."); }
                if ($file_ext !== 'pdf') { throw new Exception("Errore riga $riga_numero: È possibile allegare solo file in formato PDF."); }

                $nuovo_nome_file = $nuova_distinta_id . '_' . time() . '_' . preg_replace("/[^a-zA-Z0-9-_\.]/", "", $file_name);
                $percorso_destinazione = __DIR__ . '/../uploads/' . $nuovo_nome_file;

                if (move_uploaded_file($file_tmp_path, $percorso_destinazione)) {
                    $pdo->prepare("UPDATE distinte SET file_allegato = ? WHERE id = ?")->execute([$nuovo_nome_file, $nuova_distinta_id]);
                } else { throw new Exception("Errore riga $riga_numero: Impossibile salvare il file allegato."); }
            }

            $righe_inserite++;
            $collo_progressivo_totale = 1;
            // Cicla su ogni tipo di collo per creare i barcode e i record nella tabella 'colli'.
            foreach ($tipi_collo as $tipo => $quantita) {
                for ($i = 0; $i < $quantita; $i++) {
                    $barcode = date('y') . str_pad($id_fornitore_loggato, 3, '0', STR_PAD_LEFT) . str_pad($nuova_distinta_id, 6, '0', STR_PAD_LEFT) . str_pad($data['id_scarico'], 3, '0', STR_PAD_LEFT) . str_pad($collo_progressivo_totale, 3, '0', STR_PAD_LEFT);
                    $stmt_collo->execute([$nuova_distinta_id, $id_fornitore_loggato, $data['id_scarico'], $barcode, $tipo]);
                    $colli_inseriti++;
                    $collo_progressivo_totale++;
                }
            }
        }
        // Se tutto è andato a buon fine, rende permanenti le modifiche al database.
        $pdo->commit();
        $_SESSION['success_message'] = "Operazione completata! $righe_inserite distinte e $colli_inseriti colli inseriti.";

        // Scrive l'evento nel log delle attività.
        try {
            $log_attore = "Terzista: " . $nome_fornitore_loggato;
            $log_azione = "INVIO DISTINTA";
            $log_dettagli = "Inserite {$righe_inserite} nuove distinte.";
            $pdo->prepare("INSERT INTO log_attivita (attore, azione, dettagli) VALUES (?, ?, ?)")->execute([$log_attore, $log_azione, $log_dettagli]);
        } catch (PDOException $e) { /* Non blocca l'utente se la scrittura del log fallisce */ }
        
        // Invia l'email di notifica all'admin.
        try {
            $scarichi_lookup_stmt = $pdo->prepare("SELECT id, nome_scarico, giro FROM scarichi s JOIN fornitori_scarichi fs ON s.id = fs.id_scarico WHERE fs.id_fornitore = ?");
            $scarichi_lookup_stmt->execute([$id_fornitore_loggato]);
            $scarichi_disponibili_per_email = $scarichi_lookup_stmt->fetchAll(PDO::FETCH_ASSOC);
            inviaNotificaDistinte($nome_fornitore_loggato, $distinte_da_mostrare, $scarichi_disponibili_per_email);
        } catch (Exception $e) { /* Non blocca l'utente se l'invio email fallisce */ }
        
        // Reindirizza alla stessa pagina per mostrare il messaggio di successo.
        header("Location: inserisci_distinte.php");
        exit();
    } catch (Exception $e) { 
        // In caso di qualsiasi errore, annulla tutte le operazioni.
        $pdo->rollBack(); 
        $error_message = $e->getMessage(); 
    }
}

// Gestisce i messaggi di successo mostrati dopo un reindirizzamento.
if (isset($_SESSION['success_message'])) { $success_message = $_SESSION['success_message']; unset($_SESSION['success_message']); }

// Se la pagina viene caricata per la prima volta (o dopo un invio riuscito), prepara le righe da mostrare.
if (empty($distinte_da_mostrare)) {
    try {
        // Cerca se l'utente ha delle destinazioni predefinite.
        $sql_pref = "SELECT s.id, s.giro FROM scarichi s JOIN fornitori_scarichi fs ON s.id = fs.id_scarico WHERE fs.id_fornitore = ? AND fs.predefinito = 1 ORDER BY s.nome_scarico";
        $stmt_pref = $pdo->prepare($sql_pref);
        $stmt_pref->execute([$id_fornitore_loggato]);
        $destinazioni_predefinite = $stmt_pref->fetchAll(PDO::FETCH_ASSOC);
        
        if ($destinazioni_predefinite) {
            // Se ci sono preferenze, crea una riga per ciascuna.
            foreach($destinazioni_predefinite as $dest) { $distinte_da_mostrare[] = ['data_carico' => date('Y-m-d'), 'id_scarico' => $dest['id'], 'giro' => $dest['giro'], 'pallet' => 0, 'cartoni' => 0, 'buste' => 0, 'carrelli' => 0, 'rotoli' => 0, 'volume' => '', 'peso' => '', 'riferimenti' => '', 'targa' => '', 'note' => '', 'allegato' => '']; }
        } else {
            // Altrimenti, mostra una singola riga vuota.
            $distinte_da_mostrare = [['data_carico' => date('Y-m-d'), 'id_scarico' => '', 'giro' => '', 'pallet' => 0, 'cartoni' => 0, 'buste' => 0, 'carrelli' => 0, 'rotoli' => 0, 'volume' => '', 'peso' => '', 'riferimenti' => '', 'targa' => '', 'note' => '', 'allegato' => '']];
        }
    } catch(PDOException $e) { die("Errore nel caricamento delle preferenze: " . $e->getMessage()); }
}

// Recupera la lista di tutte le destinazioni abilitate per questo terzista, da mostrare nei menu a tendina.
$scarichi_disponibili = []; 
try { 
    $sql_scarichi = "SELECT s.id, s.nome_scarico, s.giro FROM scarichi s JOIN fornitori_scarichi fs ON s.id = fs.id_scarico WHERE fs.id_fornitore = ?"; 
    $stmt_scarichi = $pdo->prepare($sql_scarichi); 
    $stmt_scarichi->execute([$id_fornitore_loggato]); 
    $scarichi_disponibili = $stmt_scarichi->fetchAll(PDO::FETCH_ASSOC); 
} catch (PDOException $e) { die("Errore caricamento destinazioni: " . $e->getMessage()); }

// Prepara le variabili per i limiti di data del calendario.
$min_date = date('Y-m-d', strtotime('-30 days'));
$max_date = date('Y-m-d', strtotime('+30 days'));
// Genera il token di sicurezza per il modulo.
$csrf_token = generaTokenCsrf();
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8"><title>Inserisci Distinte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
    <style>
        body { background-color: #f8f9fa; }
        .file-upload-wrapper { position: relative; overflow: hidden; display: inline-block; }
        .file-upload-wrapper input[type=file] { font-size: 100px; position: absolute; left: 0; top: 0; opacity: 0; cursor: pointer; }
        .file-upload-wrapper .btn { padding: .2rem .5rem; }
    </style>
</head>
<body>
    <div class="container-fluid my-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2>Inserimento Nuove Distinte</h2>
            <a href="dashboard_fornitori.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i> Torna alla Dashboard</a>
        </div>

        <?php if (!empty($success_message)): ?><div class="alert alert-success"><?php echo $success_message; ?></div><?php endif; ?>
        <?php if (!empty($error_message)): ?><div class="alert alert-danger"><?php echo $error_message; ?></div><?php endif; ?>

        <div class="card mb-4">
            <div class="card-body">
                <form action="inserisci_distinte.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?php echo $csrf_token; ?>">
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle">
                            <thead class="table-light"><tr><th>Data Carico</th><th>Scarico *</th><th>Giro</th><th>Pallet</th><th>Cartoni</th><th>Buste</th><th>Carrelli</th><th>Rotoli</th><th>Volume</th><th>Peso *</th><th>Riferimenti *</th><th>Targa</th><th>Note</th><th>Allegato</th><th></th></tr></thead>
                            <tbody id="distinte-tbody">
                                <?php foreach ($distinte_da_mostrare as $index => $distinta): ?>
                                <tr>
                                    <td style="min-width: 150px;"><input type="date" class="form-control form-control-sm" name="distinte[<?php echo $index; ?>][data_carico]" value="<?php echo htmlspecialchars($distinta['data_carico']); ?>" min="<?php echo $min_date; ?>" max="<?php echo $max_date; ?>" required></td>
                                    <td style="min-width: 200px;"><select class="form-select form-select-sm scarico-select" name="distinte[<?php echo $index; ?>][id_scarico]" required><option value="">Seleziona...</option><?php foreach ($scarichi_disponibili as $scarico): ?><option value="<?php echo $scarico['id']; ?>" data-giro="<?php echo htmlspecialchars($scarico['giro']); ?>" <?php if ($scarico['id'] == $distinta['id_scarico']) echo 'selected'; ?> ><?php echo htmlspecialchars($scarico['nome_scarico']); ?></option><?php endforeach; ?></select></td>
                                    <td style="width: 80px;"><input type="text" class="form-control form-control-sm giro-input" name="distinte[<?php echo $index; ?>][giro]" value="<?php echo htmlspecialchars($distinta['giro']); ?>" readonly></td>
                                    <td style="width: 90px;"><input type="number" class="form-control form-control-sm" name="distinte[<?php echo $index; ?>][pallet]" min="0" max="99" value="<?php echo htmlspecialchars($distinta['pallet'] ?? 0); ?>"></td>
                                    <td style="width: 90px;"><input type="number" class="form-control form-control-sm" name="distinte[<?php echo $index; ?>][cartoni]" min="0" max="99" value="<?php echo htmlspecialchars($distinta['cartoni'] ?? 0); ?>"></td>
                                    <td style="width: 90px;"><input type="number" class="form-control form-control-sm" name="distinte[<?php echo $index; ?>][buste]" min="0" max="99" value="<?php echo htmlspecialchars($distinta['buste'] ?? 0); ?>"></td>
                                    <td style="width: 90px;"><input type="number" class="form-control form-control-sm" name="distinte[<?php echo $index; ?>][carrelli]" min="0" max="99" value="<?php echo htmlspecialchars($distinta['carrelli'] ?? 0); ?>"></td>
                                    <td style="width: 90px;"><input type="number" class="form-control form-control-sm" name="distinte[<?php echo $index; ?>][rotoli]" min="0" max="99" value="<?php echo htmlspecialchars($distinta['rotoli'] ?? 0); ?>"></td>
                                    <td style="width: 100px;"><input type="number" class="form-control form-control-sm" name="distinte[<?php echo $index; ?>][volume]" step="0.01" min="0" max="99" value="<?php echo htmlspecialchars($distinta['volume']); ?>"></td>
                                    <td style="width: 100px;"><input type="number" class="form-control form-control-sm" name="distinte[<?php echo $index; ?>][peso]" step="0.01" min="0" max="999" value="<?php echo htmlspecialchars($distinta['peso']); ?>" required></td>
                                    <td style="min-width: 150px;"><input type="text" class="form-control form-control-sm" name="distinte[<?php echo $index; ?>][riferimenti]" pattern="[a-zA-Z0-9\s.,\-\/()_]+" title="Caratteri non validi" value="<?php echo htmlspecialchars($distinta['riferimenti']); ?>" required></td>
                                    <td style="min-width: 120px;"><input type="text" class="form-control form-control-sm" name="distinte[<?php echo $index; ?>][targa]" value="<?php echo htmlspecialchars($distinta['targa']); ?>"></td>
                                    <td style="min-width: 200px;"><textarea class="form-control form-control-sm" name="distinte[<?php echo $index; ?>][note]" rows="1" pattern="[a-zA-Z0-9\s.,\-\/()_]+" title="Caratteri non validi"><?php echo htmlspecialchars($distinta['note'] ?? ''); ?></textarea></td>
                                    <td style="width: 60px; text-align: center;"><div class="file-upload-wrapper"><button class="btn btn-outline-secondary btn-sm" type="button" title="Allega PDF">📎</button><input type="file" name="distinte[<?php echo $index; ?>][allegato]" accept=".pdf"></div></td>
                                    <td style="width: 50px; text-align: center;"><?php if ($index > 0 || count($distinte_da_mostrare) > 1): ?><button type="button" class="btn btn-danger btn-sm remove-row-btn">X</button><?php endif; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex justify-content-between mt-3"><button type="button" id="add-row-btn" class="btn btn-secondary">+ Aggiungi Riga</button><button type="submit" class="btn btn-primary">Invia Tutte le Distinte</button></div>
                </form>
            </div>
        </div>
    </div>
    <script src="../js/dashboard.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>