<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login_admin.php');
    exit();
}

require_once '../db_conn.php';

$success_message = '';
if (isset($_SESSION['success_message'])) {
    $success_message = $_SESSION['success_message'];
    unset($_SESSION['success_message']);
}

try {
    $fornitori = $pdo->query("SELECT id, nome FROM fornitori ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
    $scarichi = $pdo->query("SELECT id, nome_scarico FROM scarichi ORDER BY nome_scarico")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { die("Errore nel caricamento dei dati per i filtri: " . $e->getMessage()); }

if (empty($_GET)) {
    $filtro_data_dal = date('Y-m-d');
    $filtro_data_al = date('Y-m-d');
    $filtro_fornitore = '';
    $filtro_scarico = '';
} else {
    $filtro_data_dal = $_GET['data_dal'] ?? '';
    $filtro_data_al = $_GET['data_al'] ?? '';
    $filtro_fornitore = $_GET['id_fornitore'] ?? '';
    $filtro_scarico = $_GET['id_scarico'] ?? '';
}

// Query aggiornata per includere anche file_allegato
$sql = "SELECT d.id, d.data_carico, d.riferimenti, f.nome AS nome_fornitore, s.nome_scarico, s.giro, d.pallet, d.cartoni, d.buste, d.carrelli, d.rotoli, d.note, d.file_allegato 
        FROM distinte d 
        JOIN fornitori f ON d.id_fornitore = f.id 
        JOIN scarichi s ON d.id_scarico = s.id 
        WHERE 1=1";
$params = [];
if (!empty($filtro_data_dal)) { $sql .= " AND d.data_carico >= ?"; $params[] = $filtro_data_dal; }
if (!empty($filtro_data_al)) { $sql .= " AND d.data_carico <= ?"; $params[] = $filtro_data_al; }
if (!empty($filtro_fornitore)) { $sql .= " AND d.id_fornitore = ?"; $params[] = $filtro_fornitore; }
if (!empty($filtro_scarico)) { $sql .= " AND d.id_scarico = ?"; $params[] = $filtro_scarico; }
$sql .= " ORDER BY d.id DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $tutte_le_distinte = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { die("Errore nel recupero delle distinte: " . $e->getMessage()); }

$somme_colli = ['pallet' => 0, 'cartoni' => 0, 'buste' => 0, 'carrelli' => 0, 'rotoli' => 0];
foreach ($tutte_le_distinte as $distinta) {
    $somme_colli['pallet'] += $distinta['pallet'];
    $somme_colli['cartoni'] += $distinta['cartoni'];
    $somme_colli['buste'] += $distinta['buste'];
    $somme_colli['carrelli'] += $distinta['carrelli'];
    $somme_colli['rotoli'] += $distinta['rotoli'];
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riepilogo Distinte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/2.0.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
    <style>
        body { background-color: #f8f9fa; }
        .form-label { font-size: 0.85em; margin-bottom: 0.1rem; }
        .form-control-sm, .form-select-sm, .btn-sm { padding: .2rem .4rem; font-size: .8em; height: calc(1.6em + .4rem + 2px); }
        .btn-group .btn { margin-left: 2px; margin-right: 2px; }
        table.dataTable { width: 100% !important; margin-top: 0.5em !important; margin-bottom: 0.5em !important; }
        table.dataTable thead th, table.dataTable tbody td { padding: 0.4em 0.6em; font-size: 0.85em; vertical-align: middle; }
        .dataTables_wrapper .row:first-child, .dataTables_wrapper .row:last-child { margin-bottom: 0.2em; margin-top: 0.2em; }
        .dataTables_info, .dataTables_paginate { font-size: 0.8em; }
        .dataTables_length, .dataTables_filter { font-size: 0.8em; }
        .actions a { font-size: 1.1em; text-decoration: none; margin-right: 5px; }
        .actions a[title="Scarica Allegato"] { font-size: 1.3em; }
    </style>
</head>
<body>
    <div class="container-fluid my-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1>Riepilogo Tutte le Distinte</h1>
            <a href="dashboard_admin.php" class="btn btn-outline-secondary btn-sm">‹ Torna alla Dashboard</a>
        </div>
        <?php if ($success_message): ?><div class="alert alert-success py-2 px-3 m-0"><?php echo $success_message; ?></div><?php endif; ?>
        
        <div class="card mb-3"><div class="card-header py-2">Filtri di Ricerca</div><div class="card-body py-2"><form action="visualizza_distinte.php" method="GET" class="row g-2 align-items-end"><div class="col-lg-2 col-md-4"><label class="form-label">Da Data Carico</label><input type="date" class="form-control form-control-sm" name="data_dal" value="<?php echo htmlspecialchars($filtro_data_dal); ?>"></div><div class="col-lg-2 col-md-4"><label class="form-label">A Data Carico</label><input type="date" class="form-control form-control-sm" name="data_al" value="<?php echo htmlspecialchars($filtro_data_al); ?>"></div><div class="col-lg-3 col-md-4"><label class="form-label">Terzista</label><select class="form-select form-select-sm" name="id_fornitore"><option value="">Tutti</option><?php foreach($fornitori as $fornitore): ?><option value="<?php echo $fornitore['id']; ?>" <?php if($fornitore['id'] == $filtro_fornitore) echo 'selected'; ?>><?php echo htmlspecialchars($fornitore['nome']); ?></option><?php endforeach; ?></select></div><div class="col-lg-3 col-md-6"><label class="form-label">Destinazione</label><select class="form-select form-select-sm" name="id_scarico"><option value="">Tutte</option><?php foreach($scarichi as $scarico): ?><option value="<?php echo $scarico['id']; ?>" <?php if($scarico['id'] == $filtro_scarico) echo 'selected'; ?>><?php echo htmlspecialchars($scarico['nome_scarico']); ?></option><?php endforeach; ?></select></div><div class="col-lg-2 col-md-6 btn-group"><button type="submit" class="btn btn-primary btn-sm">Filtra</button><a href="visualizza_distinte.php" class="btn btn-secondary btn-sm">Reset</a></div></form></div></div>
        <?php if (!empty($tutte_le_distinte)): ?>
        <div class="card mb-3"><div class="card-header py-2 fw-bold">Riepilogo Risultati Filtrati</div><div class="card-body py-2"><div class="row text-center"><div class="col-md-3 border-end"><h4 class="h6 text-muted mb-1">Distinte Trovate</h4><p class="fs-4 fw-bold mb-0"><?php echo count($tutte_le_distinte); ?></p></div><div class="col-md-9"><h4 class="h6 text-muted mb-1">Riepilogo Colli</h4><p class="fs-6 fw-bold mb-0"><?php $riepilogo_colli = []; if ($somme_colli['pallet'] > 0) $riepilogo_colli[] = "Pallet: " . $somme_colli['pallet']; if ($somme_colli['cartoni'] > 0) $riepilogo_colli[] = "Cartoni: " . $somme_colli['cartoni']; if ($somme_colli['buste'] > 0) $riepilogo_colli[] = "Buste: " . $somme_colli['buste']; if ($somme_colli['carrelli'] > 0) $riepilogo_colli[] = "Carrelli: " . $somme_colli['rotoli']; echo empty($riepilogo_colli) ? 'Nessun collo' : implode(' &nbsp; | &nbsp; ', $riepilogo_colli); ?></p></div></div></div><div class="card-footer text-end py-2"><a href="esporta_csv.php?<?php echo http_build_query($_GET); ?>" class="btn btn-success btn-sm me-2"><i class="bi bi-file-earmark-spreadsheet-fill"></i> Esporta Distinte</a><a href="esporta_colli_csv.php?<?php echo http_build_query($_GET); ?>" class="btn btn-dark btn-sm"><i class="bi bi-upc-scan"></i> Esporta Colli</a></div></div>
        <?php endif; ?>
        <div class="card"><div class="card-body p-3"><div class="table-responsive"><table id="tabella-distinte" class="table table-striped table-hover table-bordered" style="width:100%"><thead class="table-light"><tr><th>ID</th><th>Data Carico</th><th>Terzista</th><th>Scarico</th><th>Giro</th><th>Riferimenti</th><th class="text-center">Pallet</th><th class="text-center">Cartoni</th><th class="text-center">Buste</th><th class="text-center">Carrelli</th><th class="text-center">Rotoli</th><th>Azioni</th></tr></thead><tbody>
            <?php foreach ($tutte_le_distinte as $distinta): ?>
                <tr>
                    <td><?php echo $distinta['id']; ?></td><td><?php echo htmlspecialchars((new DateTime($distinta['data_carico']))->format('d/m/Y')); ?></td><td><?php echo htmlspecialchars($distinta['nome_fornitore']); ?></td><td><?php echo htmlspecialchars($distinta['nome_scarico']); ?></td><td><?php echo htmlspecialchars($distinta['giro']); ?></td>
                    <td><?php echo htmlspecialchars($distinta['riferimenti']); ?><?php if (!empty($distinta['note'])): ?><a href="#" class="ms-2 view-note-btn" data-bs-toggle="modal" data-bs-target="#noteModal" data-note="<?php echo htmlspecialchars($distinta['note']); ?>" title="Visualizza nota"><i class="bi bi-chat-left-text-fill text-primary"></i></a><?php endif; ?></td>
                    <td class="text-center"><?php echo $distinta['pallet']; ?></td><td class="text-center"><?php echo $distinta['cartoni']; ?></td><td class="text-center"><?php echo $distinta['buste']; ?></td><td class="text-center"><?php echo $distinta['carrelli']; ?></td><td class="text-center"><?php echo $distinta['rotoli']; ?></td>
                    <td class="actions text-nowrap">
                        <a href="../fornitori/genera_bordero.php?id=<?php echo $distinta['id']; ?>" target="_blank" title="Stampa Borderò">📄</a>
                        <a href="../fornitori/genera_etichette.php?id=<?php echo $distinta['id']; ?>" target="_blank" title="Stampa Etichette">📦</a>
                        <a href="modifica_distinta.php?id=<?php echo $distinta['id']; ?>" title="Modifica">✏️</a>
                        <a href="elimina_distinta.php?id=<?php echo $distinta['id']; ?>" title="Elimina">🗑️</a>
                        <?php if (!empty($distinta['file_allegato'])): ?><a href="scarica_allegato.php?id=<?php echo $distinta['id']; ?>" class="text-success" target="_blank" title="Scarica Allegato">📁</a><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody></table></div></div></div>
    </div>
    <div class="modal fade" id="noteModal" tabindex="-1"><div class="modal-dialog"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Nota della Distinta</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body" id="modal-note-content" style="white-space: pre-wrap;"></div><div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Chiudi</button></div></div></div></div>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.min.js"></script>
    <script>$(document).ready(function() { $('#tabella-distinte').DataTable({"order":[[0,"desc"]], language:{"emptyTable":"Nessuna distinta trovata","search":"Cerca:","info":"Pagina _PAGE_ di _PAGES_","paginate":{"next":"Successiva","previous":"Precedente"}}}); $('#tabella-distinte').on('click', '.view-note-btn', function() { const nota = $(this).data('note'); $('#modal-note-content').text(nota); }); });</script>
</body>
</html>