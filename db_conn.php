<?php
/**
 * File di connessione per Microsoft SQL Server.
 */

// --- CONFIGURAZIONE CONNESSIONE LOCALE  ---
$host_locale = 'DESKTOP-7B85\SQLEXPRESS'; //  server locale
$dbname_locale = 'gestione_distinte_db';
$user_locale = '';
$password_locale = '';

// --- CONFIGURAZIONE CONNESSIONE PRODUZIONE (da variabili d'ambiente) ---
$host_prod = getenv('DB_HOST');
$port_prod = getenv('DB_PORT');
$dbname_prod = getenv('DB_NAME');
$user_prod = getenv('DB_USER');
$password_prod = getenv('DB_PASS');

if ($host_prod) {
    // Siamo su un server di produzione
    $dsn = "sqlsrv:Server={$host_prod},{$port_prod};Database={$dbname_prod}";
    $user = $user_prod;
    $password = $password_prod;
} else {
    // Siamo in locale
    $dsn = "sqlsrv:Server={$host_locale};Database={$dbname_locale}";
    $user = $user_locale;
    $password = $password_locale;
}

try {
    $pdo = new PDO($dsn, $user, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Errore di connessione al database: " . $e->getMessage());
}
?>