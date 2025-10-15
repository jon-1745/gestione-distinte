<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Genera un token CSRF, lo salva in sessione e lo restituisce.
 * @return string Il token generato.
 */
function generaTokenCsrf() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifica il token CSRF inviato tramite un form.
 * Se il token non è valido, termina lo script.
 */
function verificaTokenCsrf() {
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        // Se il token non esiste o non corrisponde, è un potenziale attacco.
        die('Errore di sicurezza: Token CSRF non valido.');
    }
    // Dopo averlo usato, lo cancelliamo per forzarne la rigenerazione alla prossima pagina
    unset($_SESSION['csrf_token']);
}
?>