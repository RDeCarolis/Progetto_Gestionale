<?php
session_start();

// Verifica autenticazione
if (!isset($_SESSION['ruolo'])) {
    header("Location: login.php");
    exit();
}

// Collego file di connessione al database
include_once 'connessione.php';

$message = '';
$user_id = $_SESSION['user_id'] ?? 0;

// Gestione rimozione prodotto dal carrello
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'remove' && isset($_POST['carrello_id'])) {
        $carrello_id = (int)$_POST['carrello_id'];
        $stmt = $conn->prepare("DELETE FROM carrello WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $carrello_id, $user_id);
        if ($stmt->execute()) {
            $message = "Prodotto rimosso dal carrello con successo.";
        } else {
            $message = "Errore nella rimozione del prodotto.";
        }
        $stmt->close();
    }
    
    if ($_POST['action'] === 'update_quantity' && isset($_POST['carrello_id'], $_POST['new_quantity'])) {
        $carrello_id = (int)$_POST['carrello_id'];
        $new_quantity = max(1, (int)$_POST['new_quantity']);
        $stmt = $conn->prepare("UPDATE carrello SET quantita = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("iii", $new_quantity, $carrello_id, $user_id);
        if ($stmt->execute()) {
            $message = "Quantità aggiornata con successo.";
        } else {
            $message = "Errore nell'aggiornamento della quantità.";
        }
        $stmt->close();
    }
    
    if ($_POST['action'] === 'clear_cart') {
        $stmt = $conn->prepare("DELETE FROM carrello WHERE user_id = ?");
        $stmt->bind_param("i", $user_id);
        if ($stmt->execute()) {
            $message = "Carrello svuotato con successo.";
        } else {
            $message = "Errore nello svuotamento del carrello.";
        }
        $stmt->close();
    }
}

// Recupera elementi del carrello
$carrello_items = [];
$total_items = 0;

if ($user_id > 0) {
    $sql = "SELECT carrello.id as carrello_id,
                carrello.quantita,
                carrello.data_aggiunta,
                prodotti.codice_prodotto,
                prodotti.nome_prodotto,
                prodotti.materiale_id,
                prodotti.marca_id,
                materiali.nome_materiale,
                marche.nome_marca
            FROM carrello
            JOIN prodotti ON carrello.prodotto_id = prodotti.id_prodotto 
            JOIN materiali ON prodotti.materiale_id = materiali.id_materiale
            JOIN marche ON prodotti.marca_id = marche.id_marca
            WHERE carrello.user_id = ? 
            ORDER BY carrello.data_aggiunta DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $carrello_items[] = $row;
            $total_items += $row['quantita'];
        }
    }
    $stmt->close();
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Il tuo Carrello - <?php echo htmlspecialchars($_SESSION['username'] ?? 'Utente'); ?></title>
    
    <!-- Font da Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Open+Sans:wght@400;700&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome per le icone -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    
    <link rel="stylesheet" href="style.css">
    
    <style>
        .carrello-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
        }
        
        .carrello-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 2px solid #007bff;
        }
        
        .carrello-stats {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .carrello-item {
            background: white;
            border: 1px solid #dee2e6;
            border-radius: 8px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        
        .item-details {
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 15px;
            align-items: center;
        }
        
        .item-info h4 {
            margin: 0 0 5px 0;
            color: #333;
        }
        
        .item-info p {
            margin: 0;
            color: #666;
            font-size: 0.9em;
        }
        
        .quantity-control {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .quantity-input {
            width: 60px;
            text-align: center;
            padding: 5px;
            border: 1px solid #ddd;
            border-radius: 4px;
        }
        
        .btn-small {
            padding: 8px 12px;
            font-size: 0.9em;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-update {
            background: #28a745;
            color: white;
        }
        
        .btn-remove {
            background: #dc3545;
            color: white;
        }
        
        .btn-clear {
            background: #6c757d;
            color: white;
            margin-top: 20px;
        }
        
        .empty-cart {
            text-align: center;
            padding: 50px;
            background: #f8f9fa;
            border-radius: 8px;
            margin: 20px 0;
        }
        
        .empty-cart i {
            font-size: 4em;
            color: #dee2e6;
            margin-bottom: 20px;
        }
        
        .back-link {
            display: inline-block;
            margin-top: 20px;
            padding: 10px 20px;
            background: #007bff;
            color: white;
            text-decoration: none;
            border-radius: 5px;
        }
        
        .message {
            padding: 10px;
            margin: 10px 0;
            border-radius: 4px;
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .user-welcome {
            background: #007bff;
            color: white;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            text-align: center;
        }
    </style>
</head>
<body>
    <header>
        <h1><i class="fas fa-shopping-cart"></i> Il tuo Carrello</h1>
        <nav>
            <ul>
                <li><a href="user.php">Torna ai Prodotti</a></li>
                <li><a href="logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>
    
    <div class="carrello-container">
        <div class="user-welcome">
            <h3>Benvenuto/a, <?php echo htmlspecialchars($_SESSION['username'] ?? 'Utente'); ?>!</h3>
            <p>Gestisci i tuoi prodotti nel carrello personale</p>
        </div>
        
        <?php if ($message): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>
        
        <div class="carrello-header">
            <h2><i class="fas fa-list"></i> I tuoi prodotti</h2>
            <div class="carrello-stats">
                <strong>Articoli nel carrello: <?php echo $total_items; ?></strong>
            </div>
        </div>
        
        <?php if (empty($carrello_items)): ?>
            <div class="empty-cart">
                <i class="fas fa-shopping-cart"></i>
                <h3>Il tuo carrello è vuoto</h3>
                <p>Non hai ancora aggiunto prodotti al tuo carrello.</p>
                <a href="user.php" class="back-link">
                    <i class="fas fa-arrow-left"></i> Continua lo shopping
                </a>
            </div>
        <?php else: ?>
            <?php foreach ($carrello_items as $item): ?>
                <div class="carrello-item">
                    <div class="item-details">
                        <div class="item-info">
                            <h4><?php echo htmlspecialchars($item['nome_prodotto']); ?></h4>
                            <p><strong>Codice:</strong> <?php echo htmlspecialchars($item['codice_prodotto']); ?></p>
                            <p><strong>Materiale:</strong> <?php echo htmlspecialchars($item['nome_materiale']); ?></p>
                            <p><strong>Marca:</strong> <?php echo htmlspecialchars($item['nome_marca']); ?></p>
                            <p><strong>Aggiunto il:</strong> <?php echo date('d/m/Y H:i', strtotime($item['data_aggiunta'])); ?></p>
                        </div>
                        
                        <div class="quantity-control">
                            <form method="post" style="display: inline;">
                                <input type="hidden" name="action" value="update_quantity">
                                <input type="hidden" name="carrello_id" value="<?php echo $item['carrello_id']; ?>">
                                <input type="number" name="new_quantity" value="<?php echo $item['quantita']; ?>" 
                                       min="1" max="999" class="quantity-input">
                                <button type="submit" class="btn-small btn-update">
                                    <i class="fas fa-sync"></i> Aggiorna
                                </button>
                            </form>
                        </div>
                        
                        <div>
                            <strong>Quantità: <?php echo $item['quantita']; ?></strong>
                        </div>
                        
                        <div>
                            <form method="post" style="display: inline;" 
                                  onsubmit="return confirm('Rimuovere questo prodotto dal carrello?');">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="carrello_id" value="<?php echo $item['carrello_id']; ?>">
                                <button type="submit" class="btn-small btn-remove">
                                    <i class="fas fa-trash"></i> Rimuovi
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <div style="text-align: center;">
                <form method="post" style="display: inline;" 
                      onsubmit="return confirm('Sei sicuro di voler svuotare completamente il carrello?');">
                    <input type="hidden" name="action" value="clear_cart">
                    <button type="submit" class="btn-small btn-clear">
                        <i class="fas fa-trash-alt"></i> Svuota Carrello
                    </button>
                </form>
            </div>
        <?php endif; ?>
        
        <div style="text-align: center; margin-top: 30px;">
            <a href="user.php" class="back-link">
                <i class="fas fa-arrow-left"></i> Continua lo shopping
            </a>
        </div>
    </div>
    
    <footer>
        <p>&copy; <?php echo date("Y"); ?> La Mia Azienda. Tutti i diritti riservati.</p>
    </footer>
</body>
</html>