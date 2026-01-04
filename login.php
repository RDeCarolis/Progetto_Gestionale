<?php
session_start();

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameInput = $_POST['username'] ?? '';
    $passwordInput = $_POST['password'] ?? '';

    if (!empty($usernameInput) && !empty($passwordInput)) {
        include_once 'connessione.php';

        $stmt = $conn->prepare("SELECT id, username, password, role FROM users WHERE username = ? LIMIT 1");
        if ($stmt) {
            $stmt->bind_param("s", $usernameInput);
            $stmt->execute();
            $result = $stmt->get_result();

            if ($result->num_rows === 1) {
                $user = $result->fetch_assoc();

                error_log("Ruolo trovato: >" . $user['role'] . "<");
                error_log("Debug Login - Username: " . $user['username'] . ", Password input: [hidden], Hash DB: " . substr($user['password'], 0, 20) . "...");

                // Verifica sicura della password hashata
                if (password_verify($passwordInput, $user['password'])) {
                    error_log("Debug Login - Password verification: SUCCESS");
                    $_SESSION['ruolo'] = $user['role'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['user_id'] = $user['id']; // Aggiunto per gestire il carrello

                    // Reindirizzamento in base al ruolo
                    if ($user['role'] === 'admin') {
                        header("Location: admin.php");
						
                    } elseif ($user['role'] === 'utente') {
						header("Location: user.php");
						
                    } elseif ($user['role'] === 'vendita') {
						header("Location: vendita.php");
						
                    } elseif ($user['role'] === 'magazzino') {
						header("Location: magazzino.php");
						
                    } else {
						header("Location: accesso_negato.php");
                    }
                    exit();
                } else {
                    error_log("Debug Login - Password verification: FAILED");
                    $error = "Credenziali errate!";
                }
            } else {
                error_log("Debug Login - User not found for username: " . $usernameInput);
                $error = "Credenziali errate!";
            }
            $stmt->close();
        } else {
            $error = "Errore nella preparazione della query.";
        }
        $conn->close();
    } else {
        $error = "Compila tutti i campi.";
    }
}
?>

<!DOCTYPE html>
<html lang="it">
<head>
    <meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login</title>    
    <!-- Font Awesome per le icone -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
        <style>
        /* Stili base per il form di login */
        form {
            max-width: 300px;
            margin: 100px auto;
            padding: 1em;
            border: 1px solid #ccc;
            box-shadow: 2px 2px 10px #aaa;
        }
        label {
            display: block;
            margin-bottom: 0.5em;
        }
        p.error {
            color: red;
            text-align: center;
        }
		
		/* Per dispositivi con schermo fino a 768px (tablet e smartphone in modalità landscape) */
		@media (max-width: 768px) {
			
			form {
				max-width: 500px;
				margin: 100px auto;
				padding: 1em;
				border: 1px solid #ccc;
				box-shadow: 2px 2px 10px #aaa;
			}
			
			label {
				display: block;
				margin-bottom: 0.5em;
				
			}
        }

		/* Per dispositivi molto piccoli, fino a 480px */
		@media (max-width: 480px) {
			
		}
    </style>
</head>
<body>
    <h2 style="text-align:center;">Login</h2>
    
    <?php if ($error): ?>
        <p class="error"><?php echo htmlspecialchars($error); ?></p>
    <?php endif; ?>
    
    <form method="post" action="login.php">
        <label>Username:
            <input type="text" name="username" required>
        </label>
        <label>Password:
            <input type="password" name="password" required>
        </label>
        <button type="submit">Accedi</button>
    </form>
    
    <div style="text-align: center; margin-top: 20px; padding-top: 20px; border-top: 1px solid #ddd;">
        <p>Non hai ancora un account?</p>
        <a href="registrazione.php" style="color: #007bff; text-decoration: none; font-weight: bold;">
            <i class="fas fa-user-plus"></i> Registrati qui
        </a>
    </div>
</body>
</html>