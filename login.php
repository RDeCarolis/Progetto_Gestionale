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

                // Verifica sicura della password hashata
                if (password_verify($passwordInput, $user['password'])) {
                    $_SESSION['ruolo'] = $user['role'];
                    $_SESSION['username'] = $user['username'];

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
                    $error = "Credenziali errate!";
                }
            } else {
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
</body>
</html>