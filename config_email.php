<?php
// File di configurazione per le credenziali di invio email

// Il nome che apparirà come mittente
define('NOTIFY_FROM_NAME', 'Gestionale Distinte');

// ===================================================================
// SCEGLI E DE-COMMENTA UNA SOLA DELLE DUE CONFIGURAZIONI QUI SOTTO
// ===================================================================

// --- CONFIGURAZIONE PER GMAIL ---
/*
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls');
define('SMTP_USERNAME', ''); // <-- MODIFICA QUI
define('SMTP_PASSWORD', ''); // <-- MODIFICA QUI
*/

// --- CONFIGURAZIONE PER OUTLOOK / HOTMAIL / LIVE ---
// (Attualmente attiva)

define('SMTP_HOST', 'smtp-mail.outlook.com');
define('SMTP_PORT', 587);
define('SMTP_SECURE', 'tls');
define('SMTP_USERNAME', 'la_tua_email@outlook.com'); // <-- MODIFICA QUI
define('SMTP_PASSWORD', 'la_tua_password_normale_di_outlook'); // <-- MODIFICA QUI


?>