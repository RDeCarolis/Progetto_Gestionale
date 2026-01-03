<?php
session_start();

// Verifica che l'utente loggato sia un admin
if (!isset($_SESSION['ruolo']) || $_SESSION['ruolo'] !== 'admin') {
    header("Location: login.php");
    exit();
}


// Crea la connessione
include_once 'connessione.php';

$message = '';

// Gestione dei form in POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        // Aggiungi nuovo utente
        if ($_POST['action'] === 'add') {
            $newUsername = trim($_POST['new_username'] ?? '');
            $newPassword = $_POST['new_password'] ?? '';
            $newRole     = $_POST['new_role'] ?? 'utente';
            
            if (!empty($newUsername) && !empty($newPassword)) {
                // Hash sicuro della password
                $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
                $stmt = $conn->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $newUsername, $hashedPassword, $newRole);
                if ($stmt->execute()) {
                    $message = "Utente aggiunto con successo.";
                } else {
                    $message = "Errore nell'aggiunta: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $message = "Riempire tutti i campi per aggiungere un utente.";
            }
        }
        // Aggiorna un utente: username, ruolo e (opzionalmente) password
        elseif ($_POST['action'] === 'update_user') {
            $userId          = $_POST['user_id'] ?? '';
            $updatedUsername = $_POST['new_username'] ?? '';
            $updatedPassword = $_POST['new_password'] ?? ''; // Se lasciato vuoto, non viene modificata
            $updatedRole     = $_POST['new_role'] ?? 'utente';

            if (!empty($userId) && !empty($updatedUsername)) {
                if (!empty($updatedPassword)) {
                    // Aggiornamento di username, password hashata e ruolo
                    $hashedPassword = password_hash($updatedPassword, PASSWORD_DEFAULT);
                    $stmt = $conn->prepare("UPDATE users SET username = ?, password = ?, role = ? WHERE id = ?");
                    $stmt->bind_param("sssi", $updatedUsername, $hashedPassword, $updatedRole, $userId);
                } else {
                    // Aggiornamento solo di username e ruolo, mantenendo la password attuale
                    $stmt = $conn->prepare("UPDATE users SET username = ?, role = ? WHERE id = ?");
                    $stmt->bind_param("ssi", $updatedUsername, $updatedRole, $userId);
                }
                if ($stmt->execute()) {
                    $message = "Utente aggiornato con successo.";
                } else {
                    $message = "Errore nell'aggiornamento: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $message = "Username e ID utente sono obbligatori.";
            }
        }
        // Eliminazione utente
        elseif ($_POST['action'] === 'delete') {
            $userId = $_POST['user_id'] ?? '';
            if (!empty($userId)) {
                $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
                $stmt->bind_param("i", $userId);
                if ($stmt->execute()) {
                    $message = "Utente eliminato con successo.";
                } else {
                    $message = "Errore nell'eliminazione: " . $stmt->error;
                }
                $stmt->close();
            }
        }
    }
}

// Recupera la lista degli utenti (password esclusa per sicurezza)
$users = [];
$result = $conn->query("SELECT id, username, role FROM users");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
         $users[] = $row;
    }
}
$conn->close();
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	
    <title>Gestione Utenti</title>
	<link rel="stylesheet" href="style_gest_utenze.css">
   
</head>
<body>
    <h2>Gestione Utenti</h2>
    <?php if ($message): ?>
        <p class="message"><?php echo htmlspecialchars($message); ?></p>
    <?php endif; ?>

    <!-- Form per aggiungere un nuovo utente -->
    <h3>Aggiungi Nuovo Utente</h3>
	<div class="credenziali">
		<form method="post">
			<input type="hidden" name="action" value="add">
			<label>
				Username:
				<input type="text" name="new_username" required>
			</label><br>
			<label>
				Password:
				<input type="password" name="new_password" required>
			</label><br>
			<label>
				Ruolo:
				<select name="new_role">
					<option value="utente" selected>Utente</option>
					<option value="admin">Admin</option>
					<option value="vendita">Vendita</option>
					<option value="magazzino">Magazzino</option>
				</select>
			</label><br>
			<button type="submit">Aggiungi Utente</button>
		</form>
	</div>

    <!-- Tabella con l'elenco degli utenti -->
    <h3>Elenco Utenti</h3>
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Username</th>
                <th>Ruolo Attuale</th>
                <th>Modifica Utente</th>
                <th>Elimina Utente</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($users as $user): ?>
            <tr>
                <td><?php echo htmlspecialchars($user['id']); ?></td>
                <td><?php echo htmlspecialchars($user['username']); ?></td>
                <td><?php echo htmlspecialchars($user['role']); ?></td>
                <td>
                    <!-- Form per aggiornare utente -->
                    <form method="post" style="display:inline;">
                        <input type="hidden" name="action" value="update_user">
                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                        <input type="text" name="new_username" value="<?php echo htmlspecialchars($user['username']); ?>" required>
                        <input type="password" name="new_password" placeholder="Nuova password (lascia vuoto per non modificare)">
                        <select name="new_role">
                            <option value="utente" <?php if ($user['role'] === 'utente') echo 'selected'; ?>>Utente</option>
                            <option value="admin" <?php if ($user['role'] === 'admin') echo 'selected'; ?>>Admin</option>
							<option value="vendita" <?php if ($user['role'] === 'vendita') echo 'selected'; ?>>Vendita</option>
							<option value="magazzino" <?php if ($user['role'] === 'magazzino') echo 'selected'; ?>>Magazzino</option>
                        </select>
                        <button type="submit">Aggiorna Utente</button>
                    </form>
                </td>
                <td>
                    <!-- Form per eliminare utente -->
                    <form method="post" onsubmit="return confirm('Eliminare questo utente?');" style="display:inline;">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                        <button type="submit">Elimina</button>
                    </form>
                </td>
            </tr>
           <?php endforeach; ?>
        </tbody>
    </table>
    
    <div class="torna">
		<p><a href="admin.php">Torna alla pagina principale</a></p>
	</div>
</body>
</html>