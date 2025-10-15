<?php
session_start();
if (!isset($_SESSION['fornitore_id'])) {
    header('Location: login_fornitori.php');
    exit();
}

require_once '../db_conn.php';
$id_fornitore_loggato = $_SESSION['fornitore_id'];

try {
    $stmt_scarichi = $pdo->prepare("SELECT s.id, s.nome_scarico FROM scarichi s JOIN fornitori_scarichi fs ON s.id = fs.id_scarico WHERE fs.id_fornitore = ? ORDER BY s.nome_scarico");
    $stmt_scarichi->execute([$id_fornitore_loggato]);
    $scarichi_disponibili = $stmt_scarichi->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Errore nel caricamento delle destinazioni: " . $e->getMessage());
}

$filtro_data_dal = $_GET['data_dal'] ?? '';
$filtro_data_al = $_GET['data_al'] ?? '';
$filtro_scarico = $_GET['id_scarico'] ?? '';

// QUERY AGGIORNATA: Selezioniamo 'd.note' e ordiniamo per 'd.data_invio'
$sql = "SELECT d.id, d.data_carico, d.riferimenti, s.nome_scarico, s.giro, 
               d.pallet, d.cartoni, d.buste, d.carrelli, d.rotoli, d.note
        FROM distinte d
        JOIN scarichi s ON d.id_scarico = s.id
        WHERE d.id_fornitore = ?";
$params = [$id_fornitore_loggato];

if (!empty($filtro_data_dal)) { $sql .= " AND d.data_carico >= ?"; $params[] = $filtro_data_dal; }
if (!empty($filtro_data_al)) { $sql .= " AND d.data_carico <= ?"; $params[] = $filtro_data_al; }
if (!empty($filtro_scarico)) { $sql .= " AND d.id_scarico = ?"; $params[] = $filtro_scarico; }
$sql .= " ORDER BY d.data_invio DESC, d.id DESC"; // <-- ORDINAMENTO CORRETTO

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $distinte = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    die("Errore nel recupero delle distinte: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Storico Spedizioni</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/2.0.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
    <style>
        body { background-color: #f8f9fa; }
        .dataTables_wrapper .row:first-child { margin-bottom: 0.5em; }
        .dataTables_wrapper .row:last-child { margin-top: 0.5em; }
        table.dataTable thead th, table.dataTable tbody td { padding: 8px; font-size: 0.9em; }
        .form-label { font-size: 0.9em; margin-bottom: 0.2rem; }
        .form-control-sm, .form-select-sm { height: calc(1.5em + .5rem + 2px); padding: .25rem .5rem; font-size: .875em; }
        .btn-sm { padding: .25rem .5rem; font-size: .875em; }
    </style>
</head>
<body>
    <div class="container-fluid my-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1>Storico Completo Spedizioni</h1>
            <a href="dashboard_fornitori.php" class="btn btn-outline-secondary btn-sm">‹ Torna alla Dashboard</a>
        </div>
        
        <div class="card mb-4">
            <div class="card-header">Filtri di Ricerca</div>
            <div class="card-body">
                <form action="storico_fornitore.php" method="GET" class="row g-3 align-items-end">
                    <div class="col-md-3"><label for="data_dal" class="form-label">Da Data Carico</label><input type="date" class="form-control form-control-sm" id="data_dal" name="data_dal" value="<?php echo htmlspecialchars($filtro_data_dal); ?>"></div>
                    <div class="col-md-3"><label for="data_al" class="form-label">A Data Carico</label><input type="date" class="form-control form-control-sm" id="data_al" name="data_al" value="<?php echo htmlspecialchars($filtro_data_al); ?>"></div>
                    <div class="col-md-4"><label for="id_scarico" class="form-label">Destinazione</label><select class="form-select form-select-sm" id="id_scarico" name="id_scarico"><option value="">Tutte</option><?php foreach($scarichi_disponibili as $scarico): ?><option value="<?php echo $scarico['id']; ?>" <?php if($scarico['id'] == $filtro_scarico) echo 'selected'; ?>><?php echo htmlspecialchars($scarico['nome_scarico']); ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-2 text-end"><button type="submit" class="btn btn-primary btn-sm">Filtra</button><a href="storico_fornitore.php" class="btn btn-secondary btn-sm">Reset</a></div>
                </form>
            </div>
        </div>

        <?php if (!empty($distinte)): ?>
        <div class="card mb-4">
            <div class="card-body d-flex justify-content-between align-items-center py-2">
                <span class="fs-6"><strong><?php echo count($distinte); ?></strong> risultati trovati.</span>
                <div>
                    <?php $ids_filtrati = implode(',', array_column($distinte, 'id')); ?>
                    <a href="genera_bordero.php?ids=<?php echo $ids_filtrati; ?>" target="_blank" class="btn btn-secondary btn-sm me-2">Stampa Borderò Filtrati</a>
                    <a href="genera_etichette.php?ids=<?php echo $ids_filtrati; ?>" target="_blank" class="btn btn-secondary btn-sm">Stampa Etichette Filtrate</a>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table id="tabella-storico" class="table table-striped table-hover table-bordered" style="width:100%">
                        <thead class="table-light">
                            <tr>
                                <th>Data Carico</th><th>Destinazione</th><th>Giro</th><th>Riferimenti</th>
                                <th class="text-center">Pallet</th><th class="text-center">Cartoni</th><th class="text-center">Buste</th><th class="text-center">Carrelli</th><th class="text-center">Rotoli</th>
                                <th>Azioni</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($distinte as $distinta): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars((new DateTime($distinta['data_carico']))->format('d/m/Y')); ?></td>
                                    <td><?php echo htmlspecialchars($distinta['nome_scarico']); ?></td>
                                    <td><?php echo htmlspecialchars($distinta['giro']); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($distinta['riferimenti']); ?>
                                        <?php if (!empty($distinta['note'])): ?>
                                            <i class="bi bi-chat-left-text-fill text-primary ms-2" title="<?php echo htmlspecialchars($distinta['note']); ?>"></i>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center"><?php echo $distinta['pallet']; ?></td>
                                    <td class="text-center"><?php echo $distinta['cartoni']; ?></td>
                                    <td class="text-center"><?php echo $distinta['buste']; ?></td>
                                    <td class="text-center"><?php echo $distinta['carrelli']; ?></td>
                                    <td class="text-center"><?php echo $distinta['rotoli']; ?></td>
                                    <td>
                                        <a href="genera_bordero.php?id=<?php echo $distinta['id']; ?>" target="_blank">Borderò</a> | 
                                        <a href="genera_etichette.php?id=<?php echo $distinta['id']; ?>" target="_blank">Etichette</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.0.8/js/dataTables.bootstrap5.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#tabella-storico').DataTable({
                "order": [], // Disattiva l'ordinamento automatico di DataTables per rispettare quello del server
                language: {
                    "emptyTable": "Nessuna distinta trovata con i filtri applicati",
                    "lengthMenu": "Mostra _MENU_ righe per pagina", "zeroRecords": "Nessun risultato trovato",
                    "info": "Pagina _PAGE_ di _PAGES_", "infoEmpty": "Nessuna riga disponibile",
                    "infoFiltered": "(filtrato da _MAX_ righe totali)", "search": "Cerca:",
                    "paginate": { "first": "Prima", "last": "Ultima", "next": "Successiva", "previous": "Precedente" }
                }
            });
        });
    </script>
</body>
</html>