<?php
session_start();

// Solo admin possono usare questa funzione
if (!isset($_SESSION['ruolo']) || $_SESSION['ruolo'] !== 'admin') {
    http_response_code(403);
    exit(json_encode(['error' => 'Accesso negato']));
}

include_once 'connessione.php';

header('Content-Type: application/json');

$field = $_POST['field'] ?? '';
$query = trim($_POST['query'] ?? '');

if (empty($field) || empty($query) || strlen($query) < 2) {
    echo json_encode(['success' => true, 'suggestions' => []]);
    exit;
}

$suggestions = [];
$searchPattern = '%' . $query . '%';

switch ($field) {
    case 'marca':
        $stmt = $conn->prepare("SELECT DISTINCT nome_marca FROM marche WHERE nome_marca LIKE ? ORDER BY nome_marca LIMIT 10");
        $stmt->bind_param("s", $searchPattern);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $suggestions[] = $row['nome_marca'];
        }
        $stmt->close();
        break;
        
    case 'materiale_nome':
        $stmt = $conn->prepare("SELECT DISTINCT nome_materiale FROM materiali WHERE nome_materiale LIKE ? ORDER BY nome_materiale LIMIT 10");
        $stmt->bind_param("s", $searchPattern);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $suggestions[] = $row['nome_materiale'];
        }
        $stmt->close();
        break;
        
    case 'materiale_codice':
        $stmt = $conn->prepare("SELECT DISTINCT codice_materiale FROM materiali WHERE codice_materiale LIKE ? ORDER BY codice_materiale LIMIT 10");
        $stmt->bind_param("s", $searchPattern);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $suggestions[] = $row['codice_materiale'];
        }
        $stmt->close();
        break;
        
    case 'fornitore_nome':
        $stmt = $conn->prepare("SELECT DISTINCT ragione_sociale FROM fornitori WHERE ragione_sociale LIKE ? ORDER BY ragione_sociale LIMIT 10");
        $stmt->bind_param("s", $searchPattern);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $suggestions[] = $row['ragione_sociale'];
        }
        $stmt->close();
        break;
        
    case 'fornitore_codice':
        $stmt = $conn->prepare("SELECT DISTINCT codice_fornitore FROM fornitori WHERE codice_fornitore LIKE ? ORDER BY codice_fornitore LIMIT 10");
        $stmt->bind_param("s", $searchPattern);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $suggestions[] = $row['codice_fornitore'];
        }
        $stmt->close();
        break;
        
    case 'descrizione':
        $stmt = $conn->prepare("SELECT DISTINCT descrizione FROM dettagli WHERE descrizione LIKE ? ORDER BY descrizione LIMIT 10");
        $stmt->bind_param("s", $searchPattern);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $suggestions[] = $row['descrizione'];
        }
        $stmt->close();
        break;
        
    case 'specifiche':
        $stmt = $conn->prepare("SELECT DISTINCT specifiche FROM dettagli WHERE specifiche LIKE ? ORDER BY specifiche LIMIT 10");
        $stmt->bind_param("s", $searchPattern);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $suggestions[] = $row['specifiche'];
        }
        $stmt->close();
        break;
}

echo json_encode(['success' => true, 'suggestions' => array_values(array_unique($suggestions))]);
?>