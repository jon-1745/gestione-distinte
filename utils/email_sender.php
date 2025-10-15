<?php
// Usiamo i namespace di PHPMailer
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Includiamo l'autoload di Composer e la nostra configurazione email
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../config_email.php';

/**
 * Invia un'email di notifica per le nuove distinte.
 */
function inviaNotificaDistinte($nome_fornitore, $distinte_inviate, $scarichi_disponibili_lookup) {
    global $pdo;
    try {
        $impostazioni = $pdo->query("SELECT chiave, valore FROM impostazioni_sistema")->fetchAll(PDO::FETCH_KEY_PAIR);
        if (empty($impostazioni['email_notifiche_attive']) || $impostazioni['email_notifiche_attive'] != '1') {
            return true;
        }
        $destinatari = $pdo->query("SELECT email FROM email_notifiche")->fetchAll(PDO::FETCH_COLUMN);
        if (empty($destinatari)) {
            return true;
        }

        $scarichi_map = [];
        foreach ($scarichi_disponibili_lookup as $scarico) {
            $scarichi_map[$scarico['id']] = ['nome' => $scarico['nome_scarico'], 'giro' => $scarico['giro']];
        }

        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USERNAME;
        $mail->Password   = SMTP_PASSWORD;
        $mail->SMTPSecure = SMTP_SECURE;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom(SMTP_USERNAME, NOTIFY_FROM_NAME);
        foreach ($destinatari as $email_destinatario) {
            $mail->addAddress($email_destinatario);
        }

        $mail->isHTML(true);
        $mail->Subject = "Nuova distinta ricevuta da (Terzista): " . $nome_fornitore;

        $body = "<h1>Riepilogo Nuove Distinte</h1>";
        $body .= "<p>Il terzista <strong>" . htmlspecialchars($nome_fornitore) . "</strong> ha inviato le seguenti distinte:</p>";
        $body .= "<table border='1' cellpadding='5' cellspacing='0' style='border-collapse: collapse; width: 100%; font-family: sans-serif;'>";
        $body .= "<thead><tr style='background-color: #f2f2f2;'><th>Destinazione</th><th>Giro</th><th>Riferimenti</th><th>Dettaglio Merce</th></tr></thead>";
        $body .= "<tbody>";
        
        foreach ($distinte_inviate as $distinta) {
            $id_scarico = $distinta['id_scarico'];
            $nome_scarico = $scarichi_map[$id_scarico]['nome'] ?? 'N/D';
            $giro = $scarichi_map[$id_scarico]['giro'] ?? 'N/D';
            
            // Creiamo la stringa di dettaglio come sulle pagine web
            $details = [];
            if (!empty($distinta['pallet']) && $distinta['pallet'] > 0) $details[] = "Pallet: " . $distinta['pallet'];
            if (!empty($distinta['cartoni']) && $distinta['cartoni'] > 0) $details[] = "Cartoni: " . $distinta['cartoni'];
            if (!empty($distinta['buste']) && $distinta['buste'] > 0) $details[] = "Buste: " . $distinta['buste'];
            if (!empty($distinta['carrelli']) && $distinta['carrelli'] > 0) $details[] = "Carrelli: " . $distinta['carrelli'];
            if (!empty($distinta['rotoli']) && $distinta['rotoli'] > 0) $details[] = "Rotoli: " . $distinta['rotoli'];
            $dettaglio_merce = implode(' | ', $details);
            
            $body .= "<tr>";
            $body .= "<td>" . htmlspecialchars($nome_scarico) . "</td>";
            $body .= "<td>" . htmlspecialchars($giro) . "</td>";
            $body .= "<td>" . htmlspecialchars($distinta['riferimenti']) . "</td>";
            $body .= "<td>" . $dettaglio_merce . "</td>";
            $body .= "</tr>";
        }

        $body .= "</tbody></table>";
        $body .= "<p style='margin-top: 20px;'>Accedi al pannello di amministrazione per visualizzare tutti i dettagli.</p>";

        $mail->Body = $body;
        $mail->send();
        return true;

    } catch (Exception $e) {
        // In produzione, loggheremmo l'errore in un file invece di mostrarlo
        // die("Errore nell'invio dell'email di notifica: " . $mail->ErrorInfo);
        return false;
    }
}

/**
 * Invia un'email di sollecito a un terzista.
 */
function inviaEmailSollecito($nome_terzista, $email_terzista, $data_sollecito) {

}