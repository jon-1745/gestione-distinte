<?php
session_start();
if (!isset($_SESSION['admin_id'])) { header('Location: login_admin.php'); exit(); }
require_once '../db_conn.php';
require_once '../utils/email_sender.php';

$id_terzista = (int)($_GET['id'] ?? 0);
$data_sollecito = $_GET['data'] ?? date('Y-m-d');

try {
    $stmt = $pdo->prepare("SELECT nome, email FROM fornitori WHERE id = ?");
    $stmt->execute([$id_terzista]);
    $terzista = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($terzista && !empty($terzista['email'])) {
        // Chiamiamo una nuova funzione per inviare il sollecito
        if (inviaEmailSollecito($terzista['nome'], $terzista['email'], $data_sollecito)) {
            $_SESSION['success_message_sollecito'] = "Sollecito inviato con successo a " . $terzista['nome'];
        } else {
            $_SESSION['success_message_sollecito'] = "Errore: impossibile inviare il sollecito."; // Usiamo success per non mostrare un errore rosso allarmante
        }
    }
} catch (PDOException $e) { /* Gestisci l'errore se vuoi */ }

header('Location: stato_invii.php?data=' . $data_sollecito);
exit();