<?php
session_start();

// Verifica autenticazione
if (!isset($_SESSION['ruolo']) || !isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Non autorizzato']);
    exit();
}

// Verifica che sia una richiesta POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Metodo non consentito']);
    exit();
}

// Collego file di connessione al database
include_once 'connessione.php';

$user_id = $_SESSION['user_id'];
$prodotto_id = isset($_POST['prodotto_id']) ? trim($_POST['prodotto_id']) : '';
$quantita = isset($_POST['quantita']) ? max(1, (int)$_POST['quantita']) : 1;

if (empty($prodotto_id)) {
    echo json_encode(['success' => false, 'message' => 'Prodotto non valido']);
    exit();
}

try {
    // Trova l'ID del prodotto dal codice prodotto
    $stmt = $conn->prepare("SELECT id_prodotto, nome_prodotto FROM prodotti WHERE codice_prodotto = ?");
    $stmt->bind_param("s", $prodotto_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        echo json_encode(['success' => false, 'message' => 'Prodotto non trovato']);
        exit();
    }
    
    $prodotto = $result->fetch_assoc();
    $real_prodotto_id = $prodotto['id_prodotto'];
    $nome_prodotto = $prodotto['nome_prodotto'];
    $stmt->close();
    
    // Verifica se il prodotto è già nel carrello dell'utente
    $stmt = $conn->prepare("SELECT id, quantita FROM carrello WHERE user_id = ? AND prodotto_id = ?");
    $stmt->bind_param("ii", $user_id, $real_prodotto_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Prodotto già nel carrello: aggiorna la quantità
        $row = $result->fetch_assoc();
        $new_quantita = $row['quantita'] + $quantita;
        
        $stmt_update = $conn->prepare("UPDATE carrello SET quantita = ? WHERE id = ?");
        $stmt_update->bind_param("ii", $new_quantita, $row['id']);
        
        if ($stmt_update->execute()) {
            echo json_encode([
                'success' => true, 
                'message' => "Quantità aggiornata nel carrello (+$quantita) per $nome_prodotto"
            ]);
        } else {
            throw new Exception("Errore nell'aggiornamento della quantità");
        }
        $stmt_update->close();
        
    } else {
        // Nuovo prodotto: inserisci nel carrello
        $stmt_insert = $conn->prepare("INSERT INTO carrello (user_id, prodotto_id, quantita, data_aggiunta) VALUES (?, ?, ?, NOW())");
        $stmt_insert->bind_param("iii", $user_id, $real_prodotto_id, $quantita);
        
        if ($stmt_insert->execute()) {
            echo json_encode([
                'success' => true, 
                'message' => "Prodotto '$nome_prodotto' aggiunto al carrello!"
            ]);
        } else {
            throw new Exception("Errore nell'aggiunta al carrello");
        }
        $stmt_insert->close();
    }
    
    $stmt->close();
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Errore del server: ' . $e->getMessage()]);
} finally {
    $conn->close();
}
?>