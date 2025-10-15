<?php
// 1. Iniziamo la sessione per poterla manipolare.
session_start();

// 2. Cancelliamo tutte le variabili di sessione (es. 'fornitore_id').
session_unset();

// 3. Distruggiamo la sessione stessa.
session_destroy();

// 4. Reindirizziamo l'utente alla pagina di login.
header("Location: login_fornitori.php");
exit();
?>