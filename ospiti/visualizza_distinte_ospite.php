<?php
session_start();
if (!isset($_SESSION['ospite_id'])) {
    header('Location: login_ospite.php');
    exit();
}
require_once '../db_conn.php';

try {
    $fornitori = $pdo->query("SELECT id, nome FROM fornitori ORDER BY nome")->fetchAll(PDO::FETCH_ASSOC);
    $scarichi = $pdo->query("SELECT id, nome_scarico FROM scarichi ORDER BY nome_scarico")->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) { die("Errore nel caricamento dei dati per i filtri: " . $e->getMessage()); }

$filtro_data_dal = $_GET['data_dal'] ?? date('Y-m-d');
$filtro_data_al = $_GET['data_al'] ?? date('Y-m-d');
$filtro_fornitore = $_GET['id_fornitore'] ?? '';
$filtro_scarico = $_GET['id_scarico'] ?? '';

$sql = "SELECT d.id, d.data_carico, d.riferimenti, f.nome AS nome_fornitore, s.nome_scarico, s.giro, d.pallet, d.cartoni, d.buste, d.carrelli, d.rotoli FROM distinte d JOIN fornitori f ON d.id_fornitore = f.id JOIN scarichi s ON d.id_scarico = s.id WHERE 1=1";
$params = [];
if (!empty($filtro_data_dal)) { $sql .= " AND d.data_carico >= ?"; $params[] = $filtro_data_dal; }
if (!empty($filtro_data_al)) { $sql .= " AND d.data_carico <= ?"; $params[] = $filtro_data_al; }
if (!empty($filtro_fornitore)) { $sql .= " AND d.id_fornitore = ?"; $params[] = $filtro_fornitore; }
if (!empty($filtro_scarico)) { $sql .= " AND d.id_scarico = ?"; $params[] = $filtro_scarico; }
$sql .= " ORDER BY d.data_carico DESC, f.nome ASC";

$distinte_raggruppate = [];
try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $distinte_filtrate = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($distinte_filtrate as $distinta) {
        $distinte_raggruppate[$distinta['data_carico']][] = $distinta;
    }
} catch (PDOException $e) { die("Errore nel recupero delle distinte: " . $e->getMessage()); }
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8"><title>Visualizzazione Distinte</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
    <style>
        body { background-color: #f8f9fa; }
        .date-separator-row td {
            background-color: #e9ecef;
            font-weight: bold;
            padding-top: 0.8rem;
            padding-bottom: 0.8rem;
            border-top: 2px solid #adb5bd;
            border-bottom: 1px solid #adb5bd;
        }
    </style>
</head>
<body>
    <div class="container-fluid my-4">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h1>Visualizzazione Distinte</h1>
            <a href="dashboard_ospite.php" class="btn btn-outline-secondary btn-sm">‹ Torna alla Dashboard</a>
        </div>
        
        <div class="card mb-4">
            <div class="card-header">Filtri di Ricerca</div>
            <div class="card-body">
                <form action="visualizza_distinte_ospite.php" method="GET" class="row g-3 align-items-end">
                    <div class="col-md"><label class="form-label">Da Data Carico</label><input type="date" class="form-control form-control-sm" name="data_dal" value="<?php echo htmlspecialchars($filtro_data_dal); ?>"></div>
                    <div class="col-md"><label class="form-label">A Data Carico</label><input type="date" class="form-control form-control-sm" name="data_al" value="<?php echo htmlspecialchars($filtro_data_al); ?>"></div>
                    <div class="col-md"><label class="form-label">Sede di Partenza</label><select class="form-select form-select-sm" name="id_fornitore"><option value="">Tutte</option><?php foreach($fornitori as $fornitore): ?><option value="<?php echo $fornitore['id']; ?>" <?php if($fornitore['id'] == $filtro_fornitore) echo 'selected'; ?>><?php echo htmlspecialchars($fornitore['nome']); ?></option><?php endforeach; ?></select></div>
                    <div class="col-md"><label class="form-label">Sede di Arrivo</label><select class="form-select form-select-sm" name="id_scarico"><option value="">Tutte</option><?php foreach($scarichi as $scarico): ?><option value="<?php echo $scarico['id']; ?>" <?php if($scarico['id'] == $filtro_scarico) echo 'selected'; ?>><?php echo htmlspecialchars($scarico['nome_scarico']); ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-auto"><button type="submit" class="btn btn-primary btn-sm">Filtra</button><a href="visualizza_distinte_ospite.php" class="btn btn-secondary btn-sm">Reset</a></div>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-striped table-hover table-bordered" style="width:100%; font-size: 0.9em;">
                        <thead class="table-light">
                            <tr>
                                <th>Sede di Partenza</th>
                                <th>Sede di Arrivo</th>
                                <th class="text-center">Giro</th>
                                <th>Riferimenti</th>
                                <th class="text-center">Pallet</th>
                                <th class="text-center">Cartoni</th>
                                <th class="text-center">Buste</th>
                                <th class="text-center">Carrelli</th>
                                <th class="text-center">Rotoli</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($distinte_raggruppate)): ?>
                                <tr><td colspan="9" class="text-center p-4">Nessuna distinta trovata con i filtri applicati.</td></tr>
                            <?php else: ?>
                                <?php foreach ($distinte_raggruppate as $data => $distinte_del_giorno): ?>
                                    <tr class="date-separator-row">
                                        <td colspan="9"><strong>Spedizioni del <?php echo htmlspecialchars((new DateTime($data))->format('d/m/Y')); ?></strong></td>
                                    </tr>
                                    <?php foreach ($distinte_del_giorno as $distinta): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($distinta['nome_fornitore']); ?></td>
                                            <td><?php echo htmlspecialchars($distinta['nome_scarico']); ?></td>
                                            <td class="text-center"><?php echo htmlspecialchars($distinta['giro']); ?></td>
                                            <td><?php echo htmlspecialchars($distinta['riferimenti']); ?></td>
                                            <td class="text-center"><?php echo $distinta['pallet']; ?></td>
                                            <td class="text-center"><?php echo $distinta['cartoni']; ?></td>
                                            <td class="text-center"><?php echo $distinta['buste']; ?></td>
                                            <td class="text-center"><?php echo $distinta['carrelli']; ?></td>
                                            <td class="text-center"><?php echo $distinta['rotoli']; ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>