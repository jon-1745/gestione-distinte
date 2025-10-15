<?php
session_start();

// Includiamo la connessione solo dopo aver controllato se dobbiamo installare
// per evitare errori se il DB non è ancora configurato.
if (str_contains($_SERVER['PHP_SELF'], 'install.php')) {
    // Se siamo sulla pagina di installazione, non fare nulla
} else {
    require_once __DIR__ . '/db_conn.php';
    try {
        $stmt = $pdo->query("SELECT COUNT(*) FROM admin");
        $admin_count = $stmt->fetchColumn();

        if ($admin_count == 0) {
            // Se non ci sono admin, reindirizza all'installazione
            header('Location: /gestione_distinte/install.php');
            exit();
        }
    } catch (PDOException $e) {
        // Se la tabella admin non esiste, reindirizza all'installazione
        // (L'errore 'table not found' indica che lo schema non è stato eseguito)
        header('Location: /gestione_distinte/install.php');
        exit();
    }
}
?>