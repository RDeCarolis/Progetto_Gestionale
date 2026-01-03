<?php
session_start();

// Solo admin possono usare questa funzione
if (!isset($_SESSION['ruolo']) || $_SESSION['ruolo'] !== 'admin') {
    http_response_code(403);
    exit(json_encode(['error' => 'Accesso negato']));
}

include_once 'connessione.php';

header('Content-Type: application/json');

if ($_POST['action'] === 'check_codice') {
    $codice = strtoupper(trim($_POST['codice'] ?? ''));
    
    if (empty($codice)) {
        echo json_encode(['exists' => false]);
        exit;
    }
    
    $stmt = $conn->prepare("SELECT COUNT(*) as count FROM prodotti WHERE UPPER(codice_prodotto) = ?");
    $stmt->bind_param("s", $codice);
    $stmt->execute();
    $stmt->bind_result($count);
    $stmt->fetch();
    $stmt->close();
    
    echo json_encode(['exists' => $count > 0, 'codice' => $codice]);
} else {
    echo json_encode(['error' => 'Azione non valida']);
}
?>