<?php
require_once 'init.php';
?>
<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Benvenuto nel Portale</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            background-color: #f8f9fa;
        }
        .portal-container {
            max-width: 900px;
            width: 100%;
        }
        .portal-card {
            text-decoration: none;
            transition: all 0.2s ease-in-out;
        }
        .portal-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.12);
        }
        .portal-card .card-body {
            min-height: 180px;
        }
    </style>
</head>
<body>
    <div class="portal-container text-center">
        <img src="img/logo.png" alt="Logo Azienda" style="max-width: 250px; margin-bottom: 2rem;">

        <div class="row g-4">
            <div class="col-md-4">
                <a href="fornitori/login_fornitori.php" class="card h-100 portal-card">
                    <div class="card-body d-flex flex-column justify-content-center align-items-center">
                        <i class="bi bi-truck" style="font-size: 3rem; color: #0d6efd;"></i>
                        <h3 class="card-title h5 mt-3">Area Terzisti</h3>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="ospiti/login_ospite.php" class="card h-100 portal-card">
                    <div class="card-body d-flex flex-column justify-content-center align-items-center">
                        <i class="bi bi-people" style="font-size: 3rem; color: #6c757d;"></i>
                        <h3 class="card-title h5 mt-3">Area Ospiti</h3>
                    </div>
                </a>
            </div>
            <div class="col-md-4">
                <a href="admin/login_admin.php" class="card h-100 portal-card">
                    <div class="card-body d-flex flex-column justify-content-center align-items-center">
                        <i class="bi bi-shield-lock" style="font-size: 3rem; color: #198754;"></i>
                        <h3 class="card-title h5 mt-3">Area Amministrazione</h3>
                    </div>
                </a>
            </div>
        </div>
    </div>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>