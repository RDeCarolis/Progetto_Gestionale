<?php
require_once 'connessione.php';

$codice = $_GET['codice'] ?? '';
$slot   = $_GET['slot'] ?? '1';

// Sicurezza: impedisce richieste strane tipo allegato42 o script malevoli
$allowedSlots = ['1','2','3','4','5','6'];
if (!in_array($slot, $allowedSlots)) {
    echo json_encode(['imageUrl' => null]);
    exit;
}

$field = "allegato{$slot}";

$query = "SELECT $field FROM prodotti WHERE codice_prodotto = ?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $codice);
$stmt->execute();
$stmt->bind_result($img);
if ($stmt->fetch() && !empty($img)) {
    echo json_encode(['imageUrl' => $img]);
} else {
    echo json_encode(['imageUrl' => null]);
}
$stmt->close();
$conn->close();