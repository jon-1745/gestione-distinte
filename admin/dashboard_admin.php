<?php
session_start();
if (!isset($_SESSION['admin_id'])) {
    header('Location: login_admin.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="icon" type="image/png" href="/gestione_distinte/img/icon.png">
    <style>
        body { background-color: #f8f9fa; }
        .dashboard-logo { height: 50px; width: auto; }
        .dashboard-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 25px; margin-top: 30px; }
        .card { display: block; background-color: #fff; border: 1px solid #dee2e6; border-radius: 8px; padding: 20px; text-decoration: none; color: #333; transition: all 0.2s ease-in-out; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
        .card:hover { transform: translateY(-5px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); border-color: #007bff; }
        .card h3 { margin: 0 0 10px 0; font-size: 1.2em; color: #007bff; }
        .card p { font-size: 0.9em; color: #6c757d; line-height: 1.5; }
    </style>
</head>
<body>
    <div class="container my-4">
        
        <header class="d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
            <div class="d-flex align-items-center">
                <img src="../img/logo.png" alt="Logo Azienda" class="dashboard-logo">
            </div>
            <a href="logout_admin.php" class="btn btn-outline-danger">Logout</a>
        </header>

        <p>Benvenuto, <?php echo htmlspecialchars($_SESSION['admin_username']); ?>! Seleziona un'operazione.</p>
        
        <div class="dashboard-grid">
            <a href="stato_invii.php" class="card">
                <h3>🔔 Stato Invii Giornalieri</h3>
                <p>Controlla quali terzisti hanno inviato le distinte e invia solleciti.</p>
            </a>
            <a href="visualizza_distinte.php" class="card">
                <h3>📊 Visualizza Distinte</h3>
                <p>Cerca, modifica ed elimina tutte le spedizioni registrate nel sistema.</p>
            </a>
            <a href="gestione_fornitori.php" class="card">
                <h3>🚚 Gestione Terzisti</h3>
                <p>Aggiungi, modifica o elimina gli account dei terzisti.</p>
            </a>
            <a href="gestione_scarichi.php" class="card">
                <h3>📍 Gestione Scarichi</h3>
                <p>Aggiungi, modifica o elimina le destinazioni della merce.</p>
            </a>
             <a href="associa_fornitori_scarichi.php" class="card">
                <h3>🔗 Associa Terzisti-Scarichi</h3>
                <p>Gestisci quali destinazioni può servire ogni terzista.</p>
            </a>
            <a href="gestione_ospiti.php" class="card">
                <h3>👤 Gestione Ospiti</h3>
                <p>Crea o gestisci gli account con accesso in sola visualizzazione.</p>
            </a>
            <a href="gestione_admin.php" class="card">
                <h3>⚙️ Gestione Utenti Admin</h3>
                <p>Aggiungi o modifica gli utenti che possono accedere a questo pannello.</p>
            </a>
            <a href="impostazioni_email.php" class="card">
                <h3>📧 Impostazioni Email</h3>
                <p>Attiva o disattiva le notifiche e gestisci i destinatari.</p>
            </a>
             <a href="importa_dati.php" class="card">
                <h3>⬆️ Importa Dati</h3>
                <p>Carica in massa nuovi terzisti o destinazioni da un file CSV.</p>
            </a>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>