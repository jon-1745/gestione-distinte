<?php
session_start();
if (!isset($_SESSION['ospite_id'])) {
    header('Location: login_ospite.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Ospite</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
    <style>
        body { background-color: #f8f9fa; }
        .card { display: block; text-decoration: none; color: #333; transition: all 0.2s ease-in-out; }
        .card:hover { transform: translateY(-5px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .card h3 { color: #007bff; }
    </style>
</head>
<body>
    <div class="container my-4" style="max-width: 900px;">
        <header class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
            <div class="d-flex align-items-center">
                <img src="../img/logo.png" alt="Logo Azienda" style="height: 50px;">
            </div>
            <a href="logout_ospite.php" class="btn btn-outline-danger">Logout</a>
        </header>

        <p class="fs-5">Benvenuto, <?php echo htmlspecialchars($_SESSION['ospite_nome']); ?>!</p>

        <div class="row mt-4 g-4">
            <div class="col-md-6">
                <a href="visualizza_distinte_ospite.php" class="card h-100">
                    <div class="card-body">
                        <h3 class="card-title">📊 Visualizza Distinte</h3>
                        <p class="card-text">Cerca e visualizza tutte le spedizioni registrate nel sistema in sola lettura.</p>
                    </div>
                </a>
            </div>
            <div class="col-md-6">
                <a href="visualizza_terzisti_ospite.php" class="card h-100">
                    <div class="card-body">
                        <h3 class="card-title">🚚 Elenco Terzisti</h3>
                        <p class="card-text">Consulta la lista di tutti i terzisti partner.</p>
                    </div>
                </a>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>