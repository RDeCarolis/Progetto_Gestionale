<!-- API per il conteggio dei prodotti nel carrello -->
<?php
    session_start();
    include_once 'connessione.php';

    header('Content-Type: application/json');

    $count = 0;
    if (isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
        $query = "SELECT SUM(quantita) as total FROM carrello WHERE user_id = ?";
        $stmt = $conn->prepare($query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        if ($row = $result->fetch_assoc()) {
            $count = $row['total'] ? (int)$row['total'] : 0;
        }
        $stmt->close();
    }

    echo json_encode(['count' => $count]);
    $conn->close();
?>